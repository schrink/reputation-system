<?php

namespace App\Nova\Actions;

use App\Models\QuestStep;
use App\Models\Tweet;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\RepScore\Verification\VerificationFactory;
use App\Services\QuestStateMachine;
use App\Services\ReputationCalculator;

class RetryStepVerification extends Action
{
    use InteractsWithQueue, Queueable;

    protected ?VerificationFactory $verificationFactory = null;

    public function __construct()
    {
        // Nova constructs actions without DI; resolve lazily in handle()
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $messages = [];

        // Lazy-resolve factory if not already set
        if ($this->verificationFactory === null) {
            $this->verificationFactory = app(VerificationFactory::class);
        }

        foreach ($models as $model) {
            $step = $model->questStep; /** @var QuestStep $step */
            $user = $model->user;

            if (!$step || !$user) {
                $messages[] = "Missing step or user on completion ID {$model->id}";
                continue;
            }

            if ($fields->unlock && $model->locked_at) {
                $model->locked_at = null;
                $model->save();
            }

            // 1) Run verification (debug only; does NOT change status)
            if ($fields->mode === 'call_api') {
                $messages[] = $this->callApiUsingHandlers(
                    $step,
                    $model,
                    (bool) $fields->debug,
                    (bool) $fields->attach_response_to_proofs,
                    $fields->admin_note ?? null,
                    (bool) ($fields->publish_to_user ?? false)
                );
                continue;
            }

            // 2) Apply verification result (re-verify AND update status based on outcome)
            if ($fields->mode === 'apply_verification') {
                $summaryJson = $this->callApiUsingHandlers(
                    $step,
                    $model,
                    (bool) $fields->debug,
                    (bool) $fields->attach_response_to_proofs,
                    $fields->admin_note ?? null,
                    (bool) ($fields->publish_to_user ?? false)
                );

                // Parse summary to decide new status
                $status = null;
                try {
                    $decoded = json_decode(str_replace('Handler verification → ', '', $summaryJson), true);
                    $status = $decoded['status'] ?? null;
                } catch (\Throwable $e) {
                    // ignore parsing failure; fall back to no-op
                }

                if ($status) {
                    $stateMachine = new QuestStateMachine(new ReputationCalculator());
                    $newStatus = match ($status) {
                        'completed' => 'completed',
                        'failed', 'locked', 'rejected', 'not_started' => 'locked',
                        default => null,
                    };
                    if ($newStatus) {
                        $proofs = is_array($model->proofs) ? $model->proofs : (json_decode($model->proofs, true) ?: []);
                        if (!empty($fields->admin_note)) {
                            $proofs['admin_note'] = $fields->admin_note;
                        }
                        $stateMachine->moveToState($model->quest_step_id, $model->user_id, $newStatus, $proofs);
                        $messages[] = 'Applied verification result → ' . $newStatus;
                        continue;
                    }
                }

                $messages[] = 'Applied verification result → no status change (unrecognized response)';
                continue;
            }

            // 3) Force process via Verifier (legacy) – kept for compatibility
            if ($fields->mode === 'force_process') {
                // Run through verifier directly without breaking Nova admin session
                $originalUser = Auth::user();
                Auth::onceUsingId($user->id);
                $verifierType = $this->mapToVerifierType($step);
                $verifier = $this->verificationFactory->make($verifierType);
                $inputs = $this->prepareInputsForRetry($step, $model);

                if (!$inputs) {
                    $messages[] = "Cannot prepare inputs for verifier ({$verifierType}) on completion ID {$model->id}";
                    continue;
                }

                try {
                    $result = $verifier->verify($step->id, $inputs);
                } finally {
                    // Restore the original admin user to avoid 403 in Nova
                    if ($originalUser) {
                        Auth::setUser($originalUser);
                    }
                }

                $summary = [
                    'success' => $result->success,
                    'status' => $result->status,
                    'message' => $result->message,
                ];
                if ($fields->attach_response_to_proofs && $result->proof) {
                    $proofs = is_array($model->proofs) ? $model->proofs : (json_decode($model->proofs, true) ?: []);
                    $proofs['retry_debug'] = [
                        'verifier_type' => $verifierType,
                        'result' => $result->proof,
                        'note' => $fields->admin_note ?? null,
                        'ts' => now()->toIso8601String(),
                    ];
                    $model->proofs = $proofs;
                    $model->save();
                }

                $messages[] = 'Force process → ' . json_encode($summary);
                continue;
            }

            // 4) Force complete
            if ($fields->mode === 'force_complete') {
                $stateMachine = new QuestStateMachine(new ReputationCalculator());
                $proofs = is_array($model->proofs) ? $model->proofs : (json_decode($model->proofs, true) ?: []);
                if (!empty($fields->admin_note)) {
                    $proofs['admin_note'] = $fields->admin_note;
                }
                $stateMachine->moveToState($model->quest_step_id, $model->user_id, 'completed', $proofs);
                $messages[] = "Forced complete for completion ID {$model->id}";
                continue;
            }

            // 5) Force reject
            if ($fields->mode === 'force_reject') {
                $stateMachine = new QuestStateMachine(new ReputationCalculator());
                $proofs = is_array($model->proofs) ? $model->proofs : (json_decode($model->proofs, true) ?: []);
                if (!empty($fields->admin_note)) {
                    $proofs['admin_note'] = $fields->admin_note;
                }
                $stateMachine->moveToState($model->quest_step_id, $model->user_id, 'rejected', $proofs);
                $messages[] = "Forced reject for completion ID {$model->id}";
                continue;
            }

            // 6) Revoke quest completion (cascade revoke using existing command)
            if ($fields->mode === 'revoke_quest') {
                $exit = Artisan::call('reputation:quest-revoke', [
                    'user_id' => $model->user_id,
                    'quest_id' => $model->quest_id,
                    '--reason' => $fields->admin_note ?? 'Revoked via Nova Retry action',
                    '--confirmed' => true,
                ]);
                $messages[] = $exit === 0
                    ? "Revoked quest for completion ID {$model->id}"
                    : "Failed to revoke quest for completion ID {$model->id}";
                continue;
            }

            $messages[] = "No or unknown mode selected for completion ID {$model->id}";
        }

        $joined = implode("\n\n", array_map(function ($m) {
            return is_string($m) ? $m : json_encode($m);
        }, $messages));

        return Action::message($joined);
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make('Mode', 'mode')
                ->options([
                    'call_api' => '1) Run verification (debug only)',
                    'apply_verification' => '2) Apply verification result (update status)',
                    'force_complete' => '3) Force complete',
                    'force_reject' => '4) Force reject',
                    'revoke_quest' => '5) Revoke quest completion',
                    'force_process' => 'Legacy: Force process via Verifier',
                ])
                ->rules('required'),

            Boolean::make('Debug output', 'debug')->nullable(),
            Boolean::make('Unlock before run', 'unlock')->nullable(),
            Boolean::make('Attach response to proofs', 'attach_response_to_proofs')->nullable(),
            Boolean::make('Publish note to user (lock reason)', 'publish_to_user')->nullable(),

            Textarea::make('Admin Note', 'admin_note')->nullable(),
        ];
    }

    private function callApiUsingHandlers(QuestStep $step, $completion, bool $debug, bool $attach, ?string $adminNote, bool $publishToUser): string
    {
        try {
            $user = $completion->user;
            if (!$user) {
                return 'No user found for completion ID ' . $completion->id;
            }

            // Map to verifier type and get the appropriate handler
            $verifierType = $this->mapToVerifierType($step);
            
            // For action-based scripts, call handler directly
            if ($verifierType === 'execute_action') {
                Log::info('Nova Retry: Using direct handler for action script', [
                    'script_path' => $step->script_path,
                    'verifier_type' => $verifierType,
                    'user_id' => $user->id,
                    'step_id' => $step->id
                ]);
                
                $handler = $this->getActionHandler($step->script_path);
                if ($handler) {
                    $params = $this->prepareActionParams($step, $completion);
                    
                    Log::info('Nova Retry: Calling handler with params', [
                        'handler' => get_class($handler),
                        'params' => $params,
                        'step_id' => $step->id,
                        'user_id' => $user->id
                    ]);
                    
                    $success = $handler->verifyAction($params, $step->id, $user);
                    
                    Log::info('Nova Retry: Handler result', [
                        'success' => $success,
                        'handler' => get_class($handler)
                    ]);
                    
                    $result = (object) [
                        'success' => $success,
                        'status' => $success ? 'completed' : 'failed',
                        'message' => $success ? 'Verification successful' : 'Verification failed',
                        'proof' => []
                    ];
                } else {
                    Log::error('Nova Retry: No handler found for script', ['script_path' => $step->script_path]);
                    return 'No handler found for script: ' . $step->script_path;
                }
            } else {
                // Use verifier factory for other types
                $verifier = $this->verificationFactory->make($verifierType);
                $inputs = $this->prepareInputsForRetry($step, $completion);
                if (!$inputs) {
                    return 'Could not prepare inputs for verifier type: ' . $verifierType;
                }
                $result = $verifier->verify($step->id, $inputs);
                
                // Special handling for tweet verification - process specific completion
                if ($step->script_path === 'tweet_verification' && $result->status === 'autopending') {
                    Log::info('Nova Retry: Tweet verification returned autopending, processing specific completion', [
                        'step_id' => $step->id,
                        'completion_id' => $completion->id,
                        'user_id' => $user->id
                    ]);
                    
                    // Run the ProcessAutoPendingTweets command for specific completion
                    \Artisan::call('tweets:process-autopending', [
                        '--completion-id' => $completion->id
                    ]);
                    
                    // Refresh the completion to get updated status
                    $completion->refresh();
                    
                    // Update result based on new status
                    if ($completion->status === 'completed') {
                        $result = (object) [
                            'success' => true,
                            'status' => 'completed',
                            'message' => 'Tweet verification completed successfully',
                            'proof' => $completion->proofs ?? []
                        ];
                    } else if ($completion->status === 'locked') {
                        $result = (object) [
                            'success' => false,
                            'status' => 'locked',
                            'message' => 'Tweet verification failed',
                            'proof' => $completion->proofs ?? []
                        ];
                    }
                }
            }
            
            $summary = [
                'success' => $result->success,
                'status' => $result->status,
                'message' => $result->message,
                'proof' => $result->proof,
            ];

            // Add admin note to retry_debug if requested
            if ($attach && $adminNote) {
                $proofs = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
                $entry = [
                    'mode' => 'nova_admin_retry',
                    'type' => 'admin_note',
                    'note' => $adminNote,
                    'verifier_type' => $verifierType,
                    'ts' => now()->toIso8601String(),
                ];
                $proofs['retry_debug'] = $this->appendRetryDebug($proofs['retry_debug'] ?? null, $entry);
                
                if ($publishToUser) {
                    $proofs['comment'] = $adminNote;
                }
                
                $completion->proofs = $proofs;
                $completion->save();
            }

            return 'Handler verification → ' . ($debug ? json_encode($summary, JSON_PRETTY_PRINT) : json_encode($summary));
            
        } catch (\Throwable $e) {
            Log::error('RetryStepVerification: Handler verification failed', ['error' => $e->getMessage()]);
            return 'Handler verification error: ' . $e->getMessage();
        }
    }

    private function getActionHandler(string $scriptPath)
    {
        switch ($scriptPath) {
            case 'PrimeBalanceCheck':
                return app(\App\RepScore\Verification\Handlers\PrimeBalanceCheckHandler::class);
            case 'PrimeDelegationCheck':
                return app(\App\RepScore\Verification\Handlers\PrimeDelegationCheckHandler::class);
            case 'WalletVerification':
                return app(\App\RepScore\Verification\Handlers\WalletVerificationHandler::class);
            case 'TxNumNexusVerification':
                return app(\App\RepScore\Verification\Handlers\TxNumNexusVerificationHandler::class);
            case 'PoolPerformanceVerification':
                return app(\App\RepScore\Verification\Handlers\PoolPerformanceVerificationHandler::class);
            case 'PoolTotalBlocksVerification':
                return app(\App\RepScore\Verification\Handlers\PoolTotalBlocksVerificationHandler::class);
            case 'TelegramGroupVerification':
                return app(\App\RepScore\Verification\Handlers\TelegramGroupVerificationHandler::class);
            case 'TwitterFollowVerification':
                return app(\App\RepScore\Verification\Handlers\TwitterFollowVerificationHandler::class);
            case 'TwitterLikeRetweetVerification':
                return app(\App\RepScore\Verification\Handlers\TwitterLikeRetweetVerificationHandler::class);
            case 'DiscordJoinVerification':
                return app(\App\RepScore\Verification\Handlers\DiscordJoinVerificationHandler::class);
            case 'YoutubeSubscriptionVerification':
                return app(\App\RepScore\Verification\Handlers\YoutubeSubscriptionVerificationHandler::class);
            default:
                return null;
        }
    }

    private function prepareActionParams(QuestStep $step, $completion): array
    {
        $proofs = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
        
        // Extract parameters from proofs or use defaults
        $params = [
            'script_path' => $step->script_path,
        ];
        
        // Add specific parameters based on script type
        switch ($step->script_path) {
            case 'PrimeBalanceCheck':
                $params['minimumBalance'] = $proofs['minimumBalance'] ?? 1000000;
                $params['network'] = $proofs['network'] ?? 'mainnet';
                break;
            case 'PrimeDelegationCheck':
                $params['network'] = $proofs['network'] ?? 'prime';
                break;
            // Add more cases as needed
        }
        
        return $params;
    }

    private function callApiAndSummarize(QuestStep $step, $completion, bool $debug, bool $attach, ?string $adminNote, bool $publishToUser): string
    {
        if (!$completion->proofs) {
            return 'No proofs available for API call.';
        }

        $proofs = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
        $scriptApiUrl = config('services.verification.base_url');
        if (!$scriptApiUrl) {
            return 'Verification service base_url is not configured.';
        }

        try {
            $apiParams = $this->prepareApiParams($step, $proofs);
            if (!$apiParams) {
                return 'Could not prepare API parameters for this step type.';
            }

            $aiScript = $apiParams['script_name'];
            if ($aiScript === 'COMBINED_ANALYSIS') {
                // emulate combined analysis minimal
                $imageUrl = $apiParams['params']['imageUrl'] ?? null;
                $text = $apiParams['params']['text'] ?? null;
                $originalScript = $apiParams['params']['original_ai_script'] ?? 'OpenAIQueryScript';

                $imageResult = null;
                $textResult = null;

                if ($imageUrl) {
                    $imageResponse = Http::post("{$scriptApiUrl}/api/scripts/OpenAIImageQueryScript", [
                        'question' => $apiParams['params']['question'] ?? '',
                        'imageUrl' => $imageUrl,
                    ]);
                    if ($imageResponse->successful()) {
                        $imageResult = $imageResponse->json();
                    }
                }

                if ($text) {
                    $textResponse = Http::post("{$scriptApiUrl}/api/scripts/{$originalScript}", [
                        'question' => $apiParams['params']['question'] ?? '',
                        'text' => $text,
                    ]);
                    if ($textResponse->successful()) {
                        $textResult = $textResponse->json();
                    }
                }

                $combinedSuccess = ($imageResult && ($imageResult['result'] === true || $imageResult['result'] === 'success'))
                    || ($textResult && ($textResult['result'] === true || $textResult['result'] === 'success'));

                $payload = [
                    'image' => $imageResult,
                    'text' => $textResult,
                    'combined_success' => $combinedSuccess,
                ];
                if ($attach) {
                    $dbg = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
                    $entry = [
                        'mode' => 'call_api',
                        'type' => 'combined',
                        'request' => [
                            'script' => 'COMBINED_ANALYSIS',
                            'params' => [
                                'question' => $apiParams['params']['question'] ?? '',
                                'imageUrl' => $imageUrl,
                                'text' => $text,
                                'original_ai_script' => $originalScript,
                            ],
                        ],
                        'response' => $payload,
                        'note' => $adminNote,
                        'ts' => now()->toIso8601String(),
                    ];
                    $dbg['retry_debug'] = $this->appendRetryDebug($dbg['retry_debug'] ?? null, $entry);
                    if ($publishToUser && !empty($adminNote)) {
                        $dbg['comment'] = $adminNote;
                    }
                    $completion->proofs = $dbg;
                    $completion->save();
                }
                return 'API combined → ' . ($debug ? json_encode($payload, JSON_PRETTY_PRINT) : json_encode($payload));
            }

            $response = Http::post("{$scriptApiUrl}/api/scripts/{$aiScript}", $apiParams['params']);
            $payload = [
                'status' => $response->status(),
                'response' => $response->json(),
            ];
            if ($attach) {
                $dbg = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
                $entry = [
                    'mode' => 'call_api',
                    'type' => 'single',
                    'request' => [
                        'script' => $aiScript,
                        'params' => $apiParams['params'],
                    ],
                    'response' => $payload,
                    'note' => $adminNote,
                    'ts' => now()->toIso8601String(),
                ];
                $dbg['retry_debug'] = $this->appendRetryDebug($dbg['retry_debug'] ?? null, $entry);
                if ($publishToUser && !empty($adminNote)) {
                    $dbg['comment'] = $adminNote;
                }
                $completion->proofs = $dbg;
                $completion->save();
            }
            return 'API single → ' . ($debug ? json_encode($payload, JSON_PRETTY_PRINT) : json_encode($payload));
        } catch (\Throwable $e) {
            Log::error('RetryStepVerification: API call failed', ['error' => $e->getMessage()]);
            return 'API error: ' . $e->getMessage();
        }
    }

    private function appendRetryDebug($existing, array $entry)
    {
        // Normalize to list of entries
        if (is_array($existing)) {
            $isAssoc = array_keys($existing) !== range(0, count($existing) - 1);
            if ($isAssoc) {
                // Wrap existing assoc into array
                return [$existing, $entry];
            }
            $existing[] = $entry;
            return $existing;
        }
        if ($existing) {
            return [$existing, $entry];
        }
        return [$entry];
    }

    private function prepareApiParams(QuestStep $step, array $proofs): ?array
    {
        switch ($step->script_path) {
            case 'tweet_verification':
                $tweetUrl = $proofs['tweet_url'] ?? '';
                $prompt = $proofs['prompt'] ?? '';
                $originalAiScript = $proofs['ai_script'] ?? 'OpenAIQueryScript';
                if (!$tweetUrl || !$prompt) {
                    return null;
                }

                if (!preg_match('/status\/(\d+)/', $tweetUrl, $matches)) {
                    return null;
                }
                $tweetId = $matches[1];
                $tweet = Tweet::where('tweet_id', $tweetId)->first();
                $text = $tweet && $tweet->content ? $tweet->content : ($proofs['text'] ?? ($proofs['content'] ?? ''));

                // If tweet has photo media, request combined analysis
                if ($tweet && $tweet->media) {
                    $media = is_array($tweet->media) ? $tweet->media : (json_decode($tweet->media, true) ?: []);
                    foreach ($media as $mediaItem) {
                        if (($mediaItem['type'] ?? '') === 'photo' && !empty($mediaItem['url'])) {
                            return [
                                'script_name' => 'COMBINED_ANALYSIS',
                                'params' => [
                                    'question' => $prompt,
                                    'imageUrl' => $mediaItem['url'],
                                    'text' => $text,
                                    'original_ai_script' => $originalAiScript,
                                ],
                            ];
                        }
                    }
                }

                // Fallback: text-only verification
                return [
                    'script_name' => $originalAiScript,
                    'params' => [
                        'question' => $prompt,
                        'text' => $text,
                    ],
                ];

            default:
                if (isset($proofs['inputs'])) {
                    return [
                        'script_name' => $step->script_path,
                        'params' => $proofs['inputs'],
                    ];
                }
                return [
                    'script_name' => $step->script_path,
                    'params' => $proofs,
                ];
        }
    }

    private function mapToVerifierType(QuestStep $step): string
    {
        $scriptPath = $step->script_path;

        $formBasedScripts = [
            'developer_portal_account', 'PoolRegistrationVerification', 'tweet_verification',
            'faucet_verification', 'evm_wallet_verification', 'utxo_wallet_verification',
            'event_code_verifier'
        ];

        $actionScripts = [
            'WalletVerification', 'PrimeBalanceCheck', 'PrimeDelegationCheck',
            'TxNumNexusVerification', 'PoolPerformanceVerification', 'PoolTotalBlocksVerification',
            'TelegramGroupVerification', 'TwitterFollowVerification', 'TwitterLikeRetweetVerification',
            'DiscordJoinVerification', 'YoutubeSubscriptionVerification',
            'streak_verification', 'referral_verification'
        ];

        if (in_array($scriptPath, $formBasedScripts)) {
            return 'input_fields';
        }
        if (in_array($scriptPath, $actionScripts)) {
            return 'execute_action';
        }
        if (stripos($scriptPath, 'quiz') !== false) {
            return 'quiz';
        }
        if (stripos($scriptPath, 'video') !== false) {
            return 'watch_video';
        }
        if ($step->validation_type === 'script') {
            return 'input_fields';
        }
        return 'manual';
    }

    private function prepareInputsForRetry(QuestStep $step, $completion): ?array
    {
        $proofs = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
        $verifierType = $this->mapToVerifierType($step);

        switch ($verifierType) {
            case 'input_fields':
                if (isset($proofs['inputs'])) {
                    return [
                        'inputs' => $proofs['inputs'],
                        'script_path' => $step->script_path,
                    ];
                }
                if ($proofs && !isset($proofs['inputs'])) {
                    return [
                        'inputs' => $proofs,
                        'script_path' => $step->script_path,
                    ];
                }
                return null;
            case 'execute_action':
                return [
                    'step_id' => $step->id,
                    'script_path' => $step->script_path,
                ];
            case 'display_text':
                return [
                    'step_id' => $step->id,
                ];
            case 'watch_video':
                return [
                    'step_id' => $step->id,
                    'video_watched' => true,
                ];
            case 'manual':
                return null;
            default:
                return null;
        }
    }

}


