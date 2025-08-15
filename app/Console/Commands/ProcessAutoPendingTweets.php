<?php

namespace App\Console\Commands;

use App\Services\QuestStateMachine;
use App\Services\ReputationCalculator;
use Illuminate\Console\Command;
use App\Models\QuestStepCompletion;
use App\Models\Tweet;
use App\RepScore\Verification\Handlers\ApiActionVerificationHandler;
use Illuminate\Support\Facades\Log;

class ProcessAutoPendingTweets extends Command
{
    protected $signature = 'tweets:process-autopending';
    protected $description = 'Processes autopending QuestStepCompletions related to tweet verification';

    public function handle()
    {
        $completions = QuestStepCompletion::where('status', 'autopending')
            ->whereHas('questStep', function ($query) {
                $query->where('script_path', 'tweet_verification');
            })
            ->get();

        foreach ($completions as $completion) {
            // Decode proofs if necessary.
            $proofs = is_array($completion->proofs)
                ? $completion->proofs
                : json_decode($completion->proofs, true);

            $tweetUrl = data_get($proofs, 'tweet_url');
            $prompt = data_get($proofs, 'prompt');
            $aiScript = data_get($proofs, 'ai_script');

            if (!$tweetUrl) {
                Log::warning("No tweet_url found for completion ID: {$completion->id}");
                continue;
            }

            $tweetId = $this->extractTweetId($tweetUrl);

            if (!$tweetId) {
                Log::warning("Invalid tweet URL for completion ID: {$completion->id} - URL: $tweetUrl");
                continue;
            }

            $tweet = Tweet::where('tweet_id', $tweetId)->first();

            if (!$tweet) {
                Log::warning("No matching tweet found for ID: $tweetId (Completion ID: {$completion->id})");
                // Mark quest as locked since the tweet doesn't exist
                $questStateMachine = new QuestStateMachine(new ReputationCalculator());
                $questStateMachine->moveToState(
                    $completion->quest_step_id,
                    $completion->user_id,
                    'locked',
                    array_merge($proofs, ['comment' => 'Tweet not found in database.'])
                );
                continue;
            }

            // Check if the tweet is invalid
            if ($tweet->status === Tweet::STATUS_INVALID || empty($tweet->content)) {
                Log::warning("Tweet ID: $tweetId is marked as invalid (Completion ID: {$completion->id})");
                $questStateMachine = new QuestStateMachine(new ReputationCalculator());
                $questStateMachine->moveToState(
                    $completion->quest_step_id,
                    $completion->user_id,
                    'locked',
                    array_merge($proofs, ['comment' => 'Tweet not available or invalid.'])
                );
                continue;
            }

            $handler = new ApiActionVerificationHandler();
            try {
                // Prepare parameters for the API action verification.
                // Check if tweet has media (images) -> use OpenAIImageQueryScript
                if ($tweet->media) {
                    $media = is_array($tweet->media) ? $tweet->media : json_decode($tweet->media, true);
                    if ($media && is_array($media) && !empty($media)) {
                        // Find first image
                        foreach ($media as $mediaItem) {
                            if (($mediaItem['type'] ?? '') === 'photo' && !empty($mediaItem['url'])) {
                                $params = [
                                    'script_path' => 'OpenAIImageQueryScript',
                                    'question' => $prompt,
                                    'imageUrl' => $mediaItem['url']
                                ];
                                Log::info("Using OpenAIImageQueryScript for image analysis", [
                                    'completion_id' => $completion->id,
                                    'image_url' => $mediaItem['url']
                                ]);
                                break;
                            }
                        }
                    }
                }
                
                // If no suitable media found, use text-based script
                if (!isset($params)) {
                    $params = [
                        'script_path' => $aiScript,
                        'text' => $tweet->content,
                        'question' => $prompt
                    ];
                    Log::info("Using OpenAIQueryScript for text analysis", [
                        'completion_id' => $completion->id
                    ]);
                }
                Log::info("Processing tweet for completion ID: {$completion->id}");
                Log::info("AI script: " . $params['script_path']);

                $result = $handler->verifyAction($params, $completion->id, $completion->user);
                $questStateMachine = new QuestStateMachine(new ReputationCalculator());
                if ($result == "success") {
                    Log::info("Tweet processed successfully for completion ID: {$completion->id}");
                    // Guard: skip if this user already has the step completed to avoid duplicate awarding
                    $alreadyCompleted = \App\Models\QuestStepCompletion::where('quest_step_id', $completion->quest_step_id)
                        ->where('user_id', $completion->user_id)
                        ->where('status', 'completed')
                        ->exists();
                    if ($alreadyCompleted) {
                        Log::info("Skipping moveToState(completed) - step already completed for user", [
                            'quest_step_id' => $completion->quest_step_id,
                            'user_id' => $completion->user_id,
                        ]);
                    } else {
                        $questStateMachine->moveToState(
                            $completion->quest_step_id,
                            $completion->user_id,
                            'completed',
                            $proofs
                        );
                    }
                } else {
                    $questStateMachine->moveToState(
                        $completion->quest_step_id,
                        $completion->user_id,
                        'locked',
                        $proofs
                    );
                    Log::error("Failed to process tweet for completion ID: {$completion->id}, moving to locked state.");
                }
            } catch (\Exception $e) {
                Log::error("Failed to process tweet for completion ID: {$completion->id} - {$e->getMessage()}");
                continue;
            }


        }

        $this->info("Processing completed.");
    }

    /**
     * Extract tweet ID from various tweet URL formats.
     *
     * This universal regex matches any URL containing "/status" or "/statuses" followed by digits.
     *
     * @param string $url
     * @return string|null
     */
    private function extractTweetId($url)
    {
        if (preg_match('/\/status(?:es)?\/(\d+)/i', $url, $matches)) {
            return $matches[1];
        }
        return null;
    }
}
