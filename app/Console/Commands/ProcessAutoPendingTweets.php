<?php

namespace App\Console\Commands;

use App\Services\QuestStateMachine;
use App\Services\ReputationCalculator;
use Illuminate\Console\Command;
use App\Models\QuestStepCompletion;
use App\Models\Tweet;
use App\RepScore\Verification\Handlers\ApiActionVerificationHandler;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class ProcessAutoPendingTweets extends Command
{
    protected $signature = 'tweets:process-autopending {--completion-id= : Process specific completion ID}';
    protected $description = 'Processes autopending QuestStepCompletions related to tweet verification';

    public function handle()
    {
        $completionId = $this->option('completion-id');
        
        if ($completionId) {
            // Process specific completion ID
            $completions = QuestStepCompletion::where('id', $completionId)
                ->whereHas('questStep', function ($query) {
                    $query->where('script_path', 'tweet_verification');
                })
                ->get();
                
            if ($completions->isEmpty()) {
                $this->error("No tweet verification completion found with ID: {$completionId}");
                return 1;
            }
            
            $this->info("Processing specific completion ID: {$completionId}");
        } else {
            // Process all autopending tweet verifications
            $completions = QuestStepCompletion::where('status', 'autopending')
                ->whereHas('questStep', function ($query) {
                    $query->where('script_path', 'tweet_verification');
                })
                ->get();
        }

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

            if (!$prompt) {
                Log::warning("No prompt found for completion ID: {$completion->id}, moving to locked state");
                $questStateMachine = new QuestStateMachine(new ReputationCalculator());
                $questStateMachine->moveToState(
                    $completion->quest_step_id,
                    $completion->user_id,
                    'locked',
                    array_merge($proofs, ['comment' => 'Missing prompt parameter for verification.'])
                );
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
                // Prepare parameters for combined AI verification
                $hasCombinedAnalysis = false;
                $imageResult = null;
                $textResult = null;

                // Check if tweet has media for combined analysis
                if ($tweet->media) {
                    $media = is_array($tweet->media) ? $tweet->media : json_decode($tweet->media, true);
                    if ($media && is_array($media) && !empty($media)) {
                        // Find first image for combined analysis
                        foreach ($media as $mediaItem) {
                            if (($mediaItem['type'] ?? '') === 'photo' && !empty($mediaItem['url'])) {
                                $hasCombinedAnalysis = true;
                                
                                Log::info("Performing combined analysis (image + text)", [
                                    'completion_id' => $completion->id,
                                    'image_url' => $mediaItem['url'],
                                    'original_ai_script' => $aiScript
                                ]);

                                // 1. Image Analysis
                                try {
                                    if (empty($mediaItem['url'])) {
                                        Log::warning("Empty image URL for completion ID: {$completion->id}");
                                        continue;
                                    }
                                    
                                    $imageParams = [
                                        'question' => $prompt,
                                        'imageUrl' => $mediaItem['url']
                                    ];
                                    
                                    $imageResponse = Http::post(
                                        config('services.verification.base_url') . '/api/scripts/OpenAIImageQueryScript', 
                                        $imageParams
                                    );
                                    
                                    // Log image analysis to retry_debug
                                    $handler->logApiCallToRetryDebug(
                                        $completion->quest_step_id,
                                        $completion->user_id,
                                        config('services.verification.base_url') . '/api/scripts/OpenAIImageQueryScript',
                                        $imageParams,
                                        $imageResponse,
                                        'original_verification',
                                        'tweet_image_analysis',
                                        'Tweet image analysis for combined verification'
                                    );
                                    
                                    if ($imageResponse->successful()) {
                                        $imageResult = $imageResponse->json();
                                        Log::info("Image analysis result", [
                                            'completion_id' => $completion->id,
                                            'result' => $imageResult
                                        ]);
                                    }
                                } catch (\Exception $e) {
                                    Log::error("Image analysis failed", [
                                        'completion_id' => $completion->id,
                                        'error' => $e->getMessage()
                                    ]);
                                }

                                // 2. Text Analysis
                                try {
                                    if (empty($tweet->content)) {
                                        Log::warning("Empty tweet content for completion ID: {$completion->id}");
                                        continue;
                                    }
                                    
                                    $textParams = [
                                        'question' => $prompt,
                                        'text' => $tweet->content
                                    ];
                                    
                                    $textResponse = Http::post(
                                        config('services.verification.base_url') . '/api/scripts/' . $aiScript, 
                                        $textParams
                                    );
                                    
                                    // Log text analysis to retry_debug
                                    $handler->logApiCallToRetryDebug(
                                        $completion->quest_step_id,
                                        $completion->user_id,
                                        config('services.verification.base_url') . '/api/scripts/' . $aiScript,
                                        $textParams,
                                        $textResponse,
                                        'original_verification',
                                        'tweet_text_analysis',
                                        'Tweet text analysis for combined verification'
                                    );
                                    
                                    if ($textResponse->successful()) {
                                        $textResult = $textResponse->json();
                                        Log::info("Text analysis result", [
                                            'completion_id' => $completion->id,
                                            'result' => $textResult
                                        ]);
                                    }
                                } catch (\Exception $e) {
                                    Log::error("Text analysis failed", [
                                        'completion_id' => $completion->id,
                                        'error' => $e->getMessage()
                                    ]);
                                }
                                
                                break; // Found image, stop looking
                            }
                        }
                    }
                }

                // Determine final result using combined logic
                if ($hasCombinedAnalysis && ($imageResult || $textResult)) {
                    $imageSuccess = $imageResult && ($imageResult['result'] === 'success' || $imageResult['result'] === true);
                    $textSuccess = $textResult && ($textResult['result'] === 'success' || $textResult['result'] === true);
                    $combinedSuccess = $imageSuccess || $textSuccess;
                    
                    // Build combined message
                    $combinedMessage = '';
                    if ($combinedSuccess) {
                        $reasons = [];
                        if ($imageSuccess) $reasons[] = "image analysis passed";
                        if ($textSuccess) $reasons[] = "text analysis passed";
                        $combinedMessage = "Combined verification successful: " . implode(' and ', $reasons) . ".";
                    } else {
                        $failures = [];
                        if ($imageResult) $failures[] = "Image: " . ($imageResult['message'] ?? 'failed');
                        if ($textResult) $failures[] = "Text: " . ($textResult['message'] ?? 'failed');
                        $combinedMessage = "Both analyses failed. " . implode(' | ', $failures);
                    }

                    // Use ApiActionVerificationHandler with combined result
                    $params = [
                        'script_path' => $aiScript,
                        'text' => $tweet->content,
                        'question' => $prompt,
                        'combined_analysis' => [
                            'image_result' => $imageResult,
                            'text_result' => $textResult,
                            'final_result' => $combinedSuccess ? 'success' : 'validation_failed',
                            'message' => $combinedMessage
                        ]
                    ];

                    Log::info("Combined analysis completed", [
                        'completion_id' => $completion->id,
                        'image_success' => $imageSuccess,
                        'text_success' => $textSuccess,
                        'combined_success' => $combinedSuccess,
                        'message' => $combinedMessage
                    ]);

                    // Simulate handler result based on combined decision
                    $result = $combinedSuccess ? "success" : false;
                } else {
                    // Fallback to original single analysis
                    $params = [
                        'script_path' => $aiScript,
                        'text' => $tweet->content,
                        'question' => $prompt
                    ];
                    Log::info("Using single text analysis (no media or combined analysis failed)", [
                        'completion_id' => $completion->id
                    ]);
                    
                    // Use original handler logic
                    $result = $handler->verifyAction($params, $completion->quest_step_id, $completion->user);
                }
                
                Log::info("Processing tweet for completion ID: {$completion->id}");
                Log::info("Final verification script: " . ($hasCombinedAnalysis ? 'COMBINED_ANALYSIS' : $params['script_path']));

                // Only call handler if we didn't already get result from combined analysis
                if (!$hasCombinedAnalysis) {
                    $result = $handler->verifyAction($params, $completion->quest_step_id, $completion->user);
                } else {
                    // For combined analysis, we already determined the result
                    // Store the combined analysis message in completion
                    if (isset($params['combined_analysis']['message'])) {
                        $completion->update([
                            'proofs->comment' => $params['combined_analysis']['message'],
                        ]);
                    }
                }
                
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
