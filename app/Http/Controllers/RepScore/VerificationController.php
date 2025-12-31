<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\RepScore\Verification\VerificationFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class VerificationController extends Controller
{
    /**
     * Handle the incoming request. Minimal inputs are step_id and verifier_type.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\RepScore\Verification\VerificationFactory  $factory
     * @return \Illuminate\Http\JsonResponse
     */
    public function handle(Request $request, VerificationFactory $factory)
    {
        $this->validatePreviewMode($request);

        $verifierType = $request->input('verifier_type');
        $verifier = $factory->make($verifierType);

        $result = $verifier->verify(
            $request->input('step_id'),
            $request->all()
        );

        $responseData = $result->toArray();
        
        // Check if handler set a redirect URL in session
        if ($redirectUrl = session()->pull('quest_redirect_url')) {
            $responseData['redirect_url'] = $redirectUrl;
        }

        return response()->json($responseData);
    }

    private function validatePreviewMode(Request $request)
    {
        $referer = $request->headers->get('referer');

        if (str_contains($referer, 'preview')) {
            abort(403, 'Preview mode active. Data will not be saved.');
        }
    }

    public function verifyTweetExternal(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tweet_url' => 'required|url',
            'prompt' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $tweetUrl = $request->input('tweet_url');
        $prompt = $request->input('prompt');
        $aiScript = 'OpenAIQueryScript'; // As per user specification

        $tweetId = $this->extractTweetIdFromUrl($tweetUrl);
        if (!$tweetId) {
            Log::warning('Invalid tweet URL or unable to extract tweet ID.', ['url' => $tweetUrl]);
            return response()->json(['error' => 'Invalid tweet URL or unable to extract tweet ID.'], 400);
        }

        $bearerToken = config('services.twitter.bearer_token');
        if (!$bearerToken) {
            Log::error('Twitter bearer token is not configured.');
            return response()->json(['error' => 'Server configuration error: Twitter API token missing.'], 500);
        }

        try {
            $twitterResponse = Http::withHeaders([
                'Authorization' => 'Bearer ' . $bearerToken,
            ])->get('https://api.twitter.com/2/tweets', [
                'ids' => $tweetId,
                'tweet.fields' => 'text',
            ]);

            if ($twitterResponse->failed()) {
                Log::error('Failed to fetch tweet from Twitter API.', [
                    'status' => $twitterResponse->status(),
                    'body' => $twitterResponse->body(),
                    'tweet_id' => $tweetId
                ]);
                // Return a more structured error if possible
                $errorDetails = $twitterResponse->json() ?? ['message' => $twitterResponse->body()];
                return response()->json(['error' => 'Failed to fetch tweet from Twitter API.', 'details' => $errorDetails], $twitterResponse->status());
            }

            $tweetData = $twitterResponse->json('data');
            if (empty($tweetData) || !isset($tweetData[0]['text'])) {
                $twitterErrors = $twitterResponse->json('errors');
                 if ($twitterErrors) {
                     Log::warning('Tweet not found or no content via Twitter API (errors returned).', ['tweet_id' => $tweetId, 'response_body' => $twitterResponse->body()]);
                     return response()->json(['error' => 'Tweet not found or no content available.', 'details' => $twitterErrors], 404);
                 }
                Log::warning('Tweet content not found in Twitter API response.', ['tweet_id' => $tweetId, 'response_body' => $twitterResponse->body()]);
                return response()->json(['error' => 'Tweet content not found in API response.'], 404);
            }
            $tweetContent = $tweetData[0]['text'];

        } catch (\Exception $e) {
            Log::error('Exception while fetching tweet from Twitter API.', [
                'tweet_id' => $tweetId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'An error occurred while fetching the tweet.'], 500);
        }

        $verificationApiUrl = config('services.verification.base_url');
        if (!$verificationApiUrl) {
            Log::error('Verification service base_url is not configured.');
            return response()->json(['error' => 'Server configuration error: Verification service URL missing.'], 500);
        }

        $aiParams = [
            'script_path' => $aiScript,
            'text' => $tweetContent,
            'question' => $prompt,
        ];

        try {
            Log::info('Calling AI verification script.', [
                'url' => "{$verificationApiUrl}/api/scripts/{$aiScript}",
                'params' => $aiParams,
            ]);

            $aiResponse = Http::post("{$verificationApiUrl}/api/scripts/{$aiScript}", $aiParams);

            Log::info('AI verification script response.', [
                'status' => $aiResponse->status(),
                'body' => $aiResponse->json(),
            ]);

            if ($aiResponse->failed()) {
                 $errorDetails = $aiResponse->json() ?? ['message' => $aiResponse->body()];
                return response()->json([
                    'error' => 'AI verification script failed.',
                    'details' => $errorDetails
                ], $aiResponse->status());
            }
            return response()->json($aiResponse->json());

        } catch (\Exception $e) {
            Log::error('Exception while calling AI verification script.', [
                'url' => "{$verificationApiUrl}/api/scripts/{$aiScript}",
                'params' => $aiParams,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'An error occurred during AI verification.'], 500);
        }
    }

    private function extractTweetIdFromUrl(string $url): ?string
    {
        // Universal regex from ProcessAutoPendingTweets.php, robust for various URL formats
        if (preg_match('/\/status(?:es)?\/(\d+)/i', $url, $matches)) {
            return $matches[1];
        }
        return null;
    }
}
