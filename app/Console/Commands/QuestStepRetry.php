<?php

namespace App\Console\Commands;

use App\Models\QuestStep;
use App\Models\QuestStepCompletion;
use App\Models\User;
use App\Models\Tweet;
use App\Models\Code;
use App\RepScore\Verification\VerificationFactory;
use App\Services\QuestStateMachine;
use App\Services\ReputationCalculator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class QuestStepRetry extends Command
{
    protected $signature = 'reputation:quest-step-retry 
                            {step_id : The ID of the quest step}
                            {user_id? : The ID of the user (optional, will prompt if not provided)}
                            {--unlock : Force unlock locked step}
                            {--dry-run : Show what would happen without making changes}
                            {--debug : Show comprehensive debug info (failures, logs, completions)}
                            {--call-api : Test verification API call and show response}
                            {--force-process : Force process this completion with full verification}
                            {--manual-approve : Manually approve this step (admin override)}';

    protected $description = 'Generic quest step retry with debugging and manual approval';

    protected QuestStateMachine $questStateMachine;
    protected VerificationFactory $verificationFactory;

    public function __construct(QuestStateMachine $questStateMachine, VerificationFactory $verificationFactory)
    {
        parent::__construct();
        $this->questStateMachine = $questStateMachine;
        $this->verificationFactory = $verificationFactory;
    }

    public function handle()
    {
        // UNIQUE MARKER - if you see this, you're running the new version
        $this->line("🚀🚀🚀 RUNNING NEW VERSION WITH COMBINED ANALYSIS 🚀🚀🚀");
        
        $stepId = $this->argument('step_id');
        $userId = $this->argument('user_id');

        // Validate step exists
        $step = QuestStep::find($stepId);
        if (!$step) {
            $this->error("Quest step with ID {$stepId} not found.");
            return 1;
        }

        // Get user ID if not provided
        if (!$userId) {
            $userId = $this->ask('Enter user ID');
        }

        $user = User::find($userId);
        if (!$user) {
            $this->error("User with ID {$userId} not found.");
            return 1;
        }

        // Get step completion
        $completion = QuestStepCompletion::where('quest_step_id', $stepId)
            ->where('user_id', $userId)
            ->first();

        if (!$completion) {
            $this->info("No completion record found for step {$stepId} and user {$userId}.");
            $this->info("Creating new completion record...");
            
            if (!$this->option('dry-run')) {
                $completion = new QuestStepCompletion([
                    'quest_step_id' => $stepId,
                    'user_id' => $userId,
                    'status' => 'not_started'
                ]);
                $completion->save();
            }
        }

        $this->displayStepInfo($step, $completion, $user);

        if ($this->option('debug')) {
            $this->showDebugInfo($step, $completion, $user);
        }

        if ($this->option('call-api')) {
            $this->callVerificationAPI($step, $completion);
        }

        if ($this->option('force-process')) {
            $this->forceProcessCompletion($step, $completion, $user);
        }

        if ($this->option('manual-approve')) {
            $this->manualApproveStep($step, $completion, $user);
        }

        // Check if step is locked
        $isLocked = $this->questStateMachine->isLocked($stepId, $userId);
        
        if ($isLocked && !$this->option('unlock')) {
            $this->warn("Step is locked until: " . $completion->locked_at->addHours(24)->format('Y-m-d H:i:s'));
            $this->warn("Use --unlock flag to force unlock, or wait for the lock to expire.");
            return 1;
        }

        if ($this->option('unlock') && $isLocked) {
            $this->warn("Unlocking step...");
            if (!$this->option('dry-run')) {
                $completion->locked_at = null;
                $completion->save();
            }
            $this->info("Step unlocked successfully.");
        }

        // Ask for retry confirmation (skip if using informational options only)
        $infoOnlyOptions = $this->option('debug') || $this->option('call-api') || 
                          $this->option('force-process') || $this->option('manual-approve');
        
        if (!$this->option('dry-run') && !$infoOnlyOptions) {
            if ($this->confirm('Do you want to retry the verification?')) {
                $this->retryVerification($step, $completion, $user);
            }
        } else if ($this->option('dry-run') && !$infoOnlyOptions) {
            $this->info("DRY RUN: Would retry verification for step {$stepId}");
        }

        return 0;
    }

    protected function displayStepInfo(QuestStep $step, ?QuestStepCompletion $completion, User $user)
    {
        $this->info("=== QUEST STEP INFORMATION ===");
        $this->line("Step ID: {$step->id}");
        $this->line("Step Name: {$step->name}");
        $this->line("Quest: " . ($step->quest ? $step->quest->name . " (ID: " . $step->quest->id . ")" : "Unknown Quest"));
        $this->line("Validation Type: {$step->validation_type}");
        $this->line("Script Path: {$step->script_path}");
        $this->line("Would use verifier: " . $this->mapToVerifierType($step));
        $this->line("User: {$user->name} ({$user->email})");
        
        if ($completion) {
            $this->line("Current Status: " . strtoupper($completion->status));
            
            if ($completion->locked_at) {
                $lockExpiry = $completion->locked_at->addHours(24);
                $isExpired = $lockExpiry < now();
                $this->line("Locked At: {$completion->locked_at->format('Y-m-d H:i:s')}");
                $this->line("Lock Expires: {$lockExpiry->format('Y-m-d H:i:s')} " . 
                    ($isExpired ? '(EXPIRED)' : '(ACTIVE)'));
            }
            
            if ($completion->completed_at) {
                $this->line("Completed At: {$completion->completed_at->format('Y-m-d H:i:s')}");
            }
        } else {
            $this->line("Current Status: NOT STARTED");
        }
        
        $this->line("");
    }

    protected function showDebugInfo(QuestStep $step, ?QuestStepCompletion $completion, User $user)
    {
        $this->info("=== COMPREHENSIVE DEBUG INFO ===");
        
        // 1. Show failure details
        $this->displayFailureDetails($completion);
        
        // 2. Show all completion records
        $this->checkAllCompletions($step, $user);
        
        // 3. Show content if available
        $this->showContentInfo($step, $completion);
        
        // 4. Show recent log entries
        $this->showLogEntries($step, $user);
    }

    protected function displayFailureDetails(?QuestStepCompletion $completion)
    {
        if (!$completion || !$completion->proofs) {
            $this->warn("No failure details available.");
            return;
        }

        $this->info("=== FAILURE DETAILS ===");
        
        $proofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
        
        if (!$proofs) {
            $this->warn("No proof data available.");
            return;
        }

        // Handle different types of proofs
        if (isset($proofs['comment'])) {
            $this->line("🤖 AI Response: {$proofs['comment']}");
        }

        // Handle quiz failures
        if (isset($proofs[0]['question'])) {
            $this->line("Quiz Results:");
            foreach ($proofs as $index => $result) {
                $status = $result['isCorrect'] ? '✓' : '✗';
                $this->line("  Question " . ($index + 1) . ": {$status}");
                $this->line("    Question: {$result['question']}");
                $this->line("    Your Answer: {$result['userAnswer']}");
                $this->line("    Correct Answer: {$result['correctAnswer']}");
                $this->line("");
            }
        }

        // Handle form data
        if (isset($proofs['inputs'])) {
            $this->line("Form Data Submitted:");
            foreach ($proofs['inputs'] as $field => $value) {
                $this->line("  {$field}: {$value}");
            }
        }

        $this->line("");
    }

    protected function checkAllCompletions(QuestStep $step, User $user)
    {
        $this->info("=== ALL COMPLETION RECORDS ===");

        $completions = QuestStepCompletion::where('quest_step_id', $step->id)
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        if ($completions->isEmpty()) {
            $this->warn("No completion records found.");
        } else {
            $this->line("Found " . $completions->count() . " completion record(s):");
            $this->line("");

            foreach ($completions as $completion) {
                $this->line("Completion ID: {$completion->id}");
                $this->line("Status: " . strtoupper($completion->status));
                $this->line("Created: {$completion->created_at}");
                $this->line("Updated: {$completion->updated_at}");
                
                if ($completion->locked_at) {
                    $lockExpiry = $completion->locked_at->addHours(24);
                    $isExpired = $lockExpiry < now();
                    $this->line("Locked At: {$completion->locked_at}");
                    $this->line("Lock Expires: {$lockExpiry} " . ($isExpired ? '(EXPIRED)' : '(ACTIVE)'));
                }
                
                if ($completion->proofs && isset($completion->proofs['comment'])) {
                    $proofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
                    $this->line("AI Response: {$proofs['comment']}");
                }
                
                $this->line("---");
            }
        }

        $this->line("");
    }

    protected function showContentInfo(QuestStep $step, ?QuestStepCompletion $completion)
    {
        if ($step->script_path !== 'tweet_verification' || !$completion || !$completion->proofs) {
            return;
        }

        $this->info("=== CONTENT INFO ===");
        
        $proofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
        $tweetUrl = $proofs['tweet_url'] ?? '';

        if ($tweetUrl && preg_match('/status\/(\d+)/', $tweetUrl, $matches)) {
            $tweetId = $matches[1];
            $tweet = Tweet::where('tweet_id', $tweetId)->first();
            
            if ($tweet && $tweet->content) {
                $this->line("Content: " . $tweet->content);
                
                if ($tweet->media) {
                    $media = is_array($tweet->media) ? $tweet->media : json_decode($tweet->media, true);
                    if ($media && is_array($media) && !empty($media)) {
                        $this->info("📷 Media Found (" . count($media) . " items):");
                        foreach ($media as $index => $mediaItem) {
                            $this->line("  " . ($index + 1) . ". " . ($mediaItem['type'] ?? 'unknown') . ": " . ($mediaItem['url'] ?? 'no URL'));
                        }
                    }
                }
            } else {
                $this->warn("Content not found in database");
            }
        }
        
        $this->line("");
    }

    protected function showLogEntries(QuestStep $step, User $user)
    {
        $this->info("=== RECENT LOG ENTRIES ===");

        $logFile = storage_path('logs/laravel.log');
        
        if (!file_exists($logFile)) {
            $this->warn("Log file not found.");
            return;
        }

        try {
            $lines = array_slice(file($logFile), -500);
            $relevantLines = [];

            foreach ($lines as $line) {
                if (strpos($line, "step_id\": {$step->id}") !== false ||
                    strpos($line, "user_id\": {$user->id}") !== false ||
                    strpos($line, $step->script_path) !== false ||
                    strpos($line, "ApiActionVerificationHandler") !== false ||
                    strpos($line, "FormVerifier") !== false) {
                    $relevantLines[] = trim($line);
                }
            }

            if (empty($relevantLines)) {
                $this->warn("No relevant log entries found.");
            } else {
                $this->line("Found " . count($relevantLines) . " relevant log entries (last 5):");
                $this->line("");
                
                foreach (array_slice($relevantLines, -5) as $line) {
                    $this->line($line);
                    $this->line("");
                }
            }
        } catch (\Exception $e) {
            $this->error("Error reading log file: " . $e->getMessage());
        }

        $this->line("");
    }

    protected function callVerificationAPI(QuestStep $step, ?QuestStepCompletion $completion)
    {
        $this->info("=== DIRECT API CALL ===");

        if (!$completion || !$completion->proofs) {
            $this->warn("No proofs available to call API with.");
            return;
        }

        $proofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
        $scriptApiUrl = config('services.verification.base_url');

        if (!$scriptApiUrl) {
            $this->error("Verification service base_url is not configured.");
            return;
        }

        Log::info('QuestStepRetry: Direct API call started', [
            'step_id' => $step->id,
            'completion_id' => $completion->id,
            'script_path' => $step->script_path,
            'api_url' => $scriptApiUrl
        ]);

        $this->line("Step Type: {$step->script_path}");
        $this->line("Validation Type: {$step->validation_type}");
        
        try {
            $this->line("🔍 DEBUG: About to call prepareApiParams");
            $apiParams = $this->prepareApiParams($step, $proofs);
            
            if (!$apiParams) {
                $this->error("Could not prepare API parameters for this step type.");
                Log::error('QuestStepRetry: Could not prepare API parameters', [
                    'step_id' => $step->id,
                    'script_path' => $step->script_path,
                    'proofs' => $proofs
                ]);
                return;
            }

            $aiScript = $apiParams['script_name'];
            $this->line("🔍 DEBUG: Prepared API params - script_name: {$aiScript}");
            
            // Handle combined analysis
            if ($aiScript === 'COMBINED_ANALYSIS') {
                $this->line("🔍 DEBUG: Detected COMBINED_ANALYSIS - calling performCombinedAnalysis");
                $this->performCombinedAnalysis($scriptApiUrl, $apiParams['params']);
            } else {
                $this->line("🔍 DEBUG: Using single analysis script: {$aiScript}");
                $this->line("API URL: {$scriptApiUrl}/api/scripts/{$aiScript}");
                $this->line("Parameters:");
                $this->line(json_encode($apiParams['params'], JSON_PRETTY_PRINT));

                Log::info('QuestStepRetry: Making API request', [
                    'url' => "{$scriptApiUrl}/api/scripts/{$aiScript}",
                    'params' => $apiParams['params'],
                    'ai_script' => $aiScript
                ]);

                $response = Http::post("{$scriptApiUrl}/api/scripts/{$aiScript}", $apiParams['params']);

                Log::info('QuestStepRetry: API response received', [
                    'status' => $response->status(),
                    'response' => $response->json(),
                    'ai_script' => $aiScript
                ]);

                $this->info("=== API RESPONSE ===");
                $this->line("Status: {$response->status()}");
                
                if ($response->successful()) {
                    $responseData = $response->json();
                    $this->line("Response:");
                    $this->line(json_encode($responseData, JSON_PRETTY_PRINT));

                    if (isset($responseData['result'])) {
                        $this->line("Result: " . $responseData['result']);
                    }
                    if (isset($responseData['message'])) {
                        $this->line("🤖 AI Response: " . $responseData['message']);
                    }
                } else {
                    $this->error("API call failed!");
                    $this->line("Error: " . $response->body());
                    Log::error('QuestStepRetry: API call failed', [
                        'status' => $response->status(),
                        'error' => $response->body(),
                        'ai_script' => $aiScript
                    ]);
                }
            } 

        } catch (\Exception $e) {
            $this->error("Exception during API call: " . $e->getMessage());
            Log::error('QuestStepRetry: Exception during API call', [
                'step_id' => $step->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }

        $this->line("");
    }

    protected function prepareApiParams(QuestStep $step, array $proofs): ?array
    {
        $this->line("🔍 DEBUG: prepareApiParams called for script_path: {$step->script_path}");
        
        switch ($step->script_path) {
            case 'tweet_verification':
                $this->line("🔍 DEBUG: Calling prepareTweetVerificationParams");
                return $this->prepareTweetVerificationParams($proofs);
                
            case 'PoolRegistrationVerification':
                $this->line("🔍 DEBUG: Calling preparePoolRegistrationParams");
                return $this->preparePoolRegistrationParams($step, $proofs);
                
            default:
                $this->line("🔍 DEBUG: Using default params preparation");
                // Generic form/input field verification
                if (isset($proofs['inputs'])) {
                    return [
                        'script_name' => $step->script_path,
                        'params' => $proofs['inputs']
                    ];
                }
                
                // Direct proof parameters  
                return [
                    'script_name' => $step->script_path,
                    'params' => $proofs
                ];
        }
    }

    protected function preparePoolRegistrationParams(QuestStep $step, array $proofs): ?array
    {
        $inputs = $proofs['inputs'] ?? $proofs;

        // Convert ticker to uppercase if present
        if (isset($inputs['ticker'])) {
            $inputs['ticker'] = strtoupper($inputs['ticker']);
        }

        // Try to get expectedCode from Code table
        $userId = Auth::id();
        if ($userId) {
            $code = Code::where('user_id', $userId)
                ->where('quest_id', $step->quest_id)
                ->where('claimed', false)
                ->first();

            if ($code) {
                $inputs['expectedCode'] = $code->code;
                $this->line("📋 Found expectedCode: {$code->code}");
            } else {
                $this->warn("⚠️  No unclaimed code found for user {$userId} and quest {$step->quest_id}");
                $this->line("This may cause verification to fail. Pool verification requires expectedCode.");
            }
        } else {
            $this->warn("⚠️  No authenticated user - cannot fetch expectedCode");
            $this->line("For full testing, use --force-process option which sets auth context.");
        }

        return [
            'script_name' => $step->script_path,
            'params' => $inputs
        ];
    }

    protected function prepareTweetVerificationParams(array $proofs): ?array
    {
        $tweetUrl = $proofs['tweet_url'] ?? '';
        $prompt = $proofs['prompt'] ?? '';
        $originalAiScript = $proofs['ai_script'] ?? 'OpenAIQueryScript'; // Original script from proofs

        $this->line("🔍 DEBUG: prepareTweetVerificationParams called");
        $this->line("🔍 DEBUG: Tweet URL: {$tweetUrl}");
        $this->line("🔍 DEBUG: Original AI Script: {$originalAiScript}");

        if (!$tweetUrl || !$prompt) {
            $this->warn("🔍 DEBUG: Missing tweet URL or prompt - returning null");
            return null;
        }

        // Extract tweet ID and fetch content
        if (!preg_match('/status\/(\d+)/', $tweetUrl, $matches)) {
            return null;
        }

        $tweetId = $matches[1];
        $tweet = Tweet::where('tweet_id', $tweetId)->first();

        if (!$tweet || !$tweet->content) {
            $this->warn("🔍 DEBUG: Tweet not found in database for ID: {$tweetId}");
            return null;
        }

        $this->line("🔍 DEBUG: Tweet found - ID: {$tweetId}, has content: " . (!empty($tweet->content) ? 'YES' : 'NO'));
        $this->line("🔍 DEBUG: Tweet has media field: " . (!empty($tweet->media) ? 'YES' : 'NO'));

        // Smart combined analysis: if tweet has media, analyze both image AND text
        if ($tweet->media) {
            $this->line("🔍 DEBUG: Tweet has media - checking for photos...");
            $media = is_array($tweet->media) ? $tweet->media : json_decode($tweet->media, true);
            if ($media && is_array($media) && !empty($media)) {
                // Find first image
                foreach ($media as $mediaItem) {
                    if (($mediaItem['type'] ?? '') === 'photo' && !empty($mediaItem['url'])) {
                        $this->line("🎯 Tweet has media - will perform COMBINED analysis (image AND text)");
                        return [
                            'script_name' => 'COMBINED_ANALYSIS',
                            'params' => [
                                'question' => $prompt,
                                'imageUrl' => $mediaItem['url'],
                                'text' => $tweet->content,
                                'original_ai_script' => $originalAiScript
                            ]
                        ];
                    }
                }
            }
        }

        // No media or no images -> use configured text-based script
        $this->line("📝 Using {$originalAiScript} for text analysis (no media)");
        return [
            'script_name' => $originalAiScript, 
            'params' => [
                'question' => $prompt,
                'text' => $tweet->content
            ]
        ];
    }

    protected function forceProcessCompletion(QuestStep $step, ?QuestStepCompletion $completion, User $user)
    {
        $this->info("=== FORCE PROCESSING COMPLETION ===");

        if (!$completion) {
            $this->error("No completion record found to process.");
            return;
        }

        Log::info('QuestStepRetry: Force processing completion', [
            'step_id' => $step->id,
            'completion_id' => $completion->id,
            'user_id' => $user->id,
            'current_status' => $completion->status
        ]);

        try {
            // Set auth context
            Auth::login($user);
            Log::info('QuestStepRetry: Auth context set', ['user_id' => $user->id]);
            
            // Get the appropriate verifier
            $verifierType = $this->mapToVerifierType($step);
            $this->line("Using verifier: {$verifierType}");
            Log::info('QuestStepRetry: Creating verifier', ['type' => $verifierType]);
            
            $verifier = $this->verificationFactory->make($verifierType);
            
            // Check if this is a tweet with media for combined analysis
            if ($step->script_path === 'tweet_verification' && $completion->proofs) {
                $proofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
                $tweetUrl = $proofs['tweet_url'] ?? '';
                
                if ($tweetUrl && preg_match('/status\/(\d+)/', $tweetUrl, $matches)) {
                    $tweetId = $matches[1];
                    $tweet = Tweet::where('tweet_id', $tweetId)->first();
                    
                    if ($tweet && $tweet->media && $tweet->content) {
                        $media = is_array($tweet->media) ? $tweet->media : json_decode($tweet->media, true);
                        if ($media && is_array($media) && !empty($media)) {
                            foreach ($media as $mediaItem) {
                                if (($mediaItem['type'] ?? '') === 'photo' && !empty($mediaItem['url'])) {
                                    $this->performDirectCombinedVerification($step, $completion, $user, $tweet, $proofs);
                                    return;
                                }
                            }
                        }
                    }
                }
            }

            // Regular single verification
            $inputs = $this->prepareInputsForRetry($step, $completion);
            Log::info('QuestStepRetry: Prepared inputs', ['inputs' => $inputs]);
            
            if (!$inputs) {
                $this->warn("Cannot prepare inputs for this step type.");
                Log::warning('QuestStepRetry: Cannot prepare inputs for step type', ['step_id' => $step->id, 'script_path' => $step->script_path]);
                return;
            }
            
            Log::info('QuestStepRetry: Starting verification', ['step_id' => $step->id, 'verifier_type' => $verifierType]);
            
            // Perform verification
            $result = $verifier->verify($step->id, $inputs);
            
            Log::info('QuestStepRetry: Verification completed', [
                'step_id' => $step->id,
                'success' => $result->success,
                'status' => $result->status,
                'message' => $result->message
            ]);
            
            $this->info("=== VERIFICATION RESULT ===");
            $this->line("Success: " . ($result->success ? 'YES' : 'NO'));
            $this->line("Status: {$result->status}");
            $this->line("Message: {$result->message}");
            
            if ($result->proof) {
                $this->info("🤖 AI Response:");
                if (is_array($result->proof) && isset($result->proof['comment'])) {
                    $this->line($result->proof['comment']);
                } else {
                    $this->line(json_encode($result->proof, JSON_PRETTY_PRINT));
                }
            }

            // Persist console attempt into retry_debug for visibility in Nova Debug panel
            if ($completion) {
                $dbg = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
                $entry = [
                    'mode' => 'cli_retry',
                    'request' => [
                        'verifier_type' => $verifierType,
                        'inputs' => $inputs,
                    ],
                    'response' => [
                        'success' => $result->success,
                        'status' => $result->status,
                        'message' => $result->message,
                        'proof' => $result->proof,
                    ],
                    'ts' => now()->toIso8601String(),
                ];
                $dbg['retry_debug'] = $this->appendRetryDebug($dbg['retry_debug'] ?? null, $entry);
                $completion->proofs = $dbg;
                $completion->save();
            }

            // Show updated completion info
            $completion->refresh();
            $this->line("Final Status: " . strtoupper($completion->status));
            
        } catch (\Exception $e) {
            $this->error("Exception during force processing: " . $e->getMessage());
            Log::error('QuestStepRetry: Exception during force processing', [
                'step_id' => $step->id,
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }

        $this->line("");
    }

    private function appendRetryDebug($existing, array $entry)
    {
        if (is_array($existing)) {
            $isAssoc = array_keys($existing) !== range(0, count($existing) - 1);
            if ($isAssoc) {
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

    protected function manualApproveStep(QuestStep $step, ?QuestStepCompletion $completion, User $user)
    {
        $this->info("=== MANUAL APPROVAL ===");

        if (!$completion) {
            $this->error("No completion record found to approve.");
            return;
        }

        $this->line("Step ID: {$step->id}");
        $this->line("Step Name: {$step->name}");
        $this->line("User: {$user->name} ({$user->email})");
        $this->line("Current Status: " . strtoupper($completion->status));

        // Show AI rejection reason if available
        if ($completion->proofs) {
            $proofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
            if (isset($proofs['comment'])) {
                $this->line("");
                $this->warn("🤖 AI Rejection Reason:");
                $this->line($proofs['comment']);
            }
        }

        $this->line("");
        
        if (!$this->confirm('Are you sure you want to manually approve this step?')) {
            $this->info("Manual approval cancelled.");
            return;
        }

        // Get reason for manual approval
        $reason = $this->ask('Enter reason for manual approval', 'Manual override by admin');

        try {
            // Update completion to completed status using QuestStateMachine
            // This ensures all the proper steps are followed (reputation calculation, MVP API, etc.)
            $questStateMachine = new QuestStateMachine(new ReputationCalculator());
            
            $proofs = $completion->proofs ? 
                (is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true)) : 
                [];
            
            $proofs['manual_approval'] = true;
            $proofs['approval_reason'] = $reason;
            $proofs['approved_at'] = now()->toISOString();
            $proofs['approved_by'] = 'Admin';

            $questStateMachine->moveToState(
                $step->id,
                $user->id,
                'completed',
                $proofs
            );

            $this->info("✅ Step manually approved successfully!");
            $this->line("Reason: {$reason}");
            $this->info("🎯 QuestStateMachine triggered - this will calculate reputation and sync to MVP API if user has wallet");

            // Show updated completion info
            $completion->refresh();
            $this->line("Updated Status: " . strtoupper($completion->status));

            if ($completion->completed_at) {
                $this->line("Completed At: {$completion->completed_at}");
            }

        } catch (\Exception $e) {
            $this->error("Error during manual approval: " . $e->getMessage());
        }

        $this->line("");
    }

    // Helper methods from original implementation
    protected function mapToVerifierType(QuestStep $step): string
    {
        if ($step->validation_type === 'manual') {
            return 'manual';
        }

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

    protected function prepareInputsForRetry(QuestStep $step, QuestStepCompletion $completion): ?array
    {
        $proofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
        $verifierType = $this->mapToVerifierType($step);
        
        switch ($verifierType) {
            case 'quiz':
                $this->warn("Quiz steps require manual input. Please use the web interface to retry.");
                return null;
                
            case 'input_fields':
                if (isset($proofs['inputs'])) {
                    return [
                        'inputs' => $proofs['inputs'],
                        'script_path' => $step->script_path
                    ];
                }
                
                if ($proofs && !isset($proofs['inputs'])) {
                    return [
                        'inputs' => $proofs,
                        'script_path' => $step->script_path
                    ];
                }
                
                $this->warn("No form inputs found in proofs to retry with.");
                return null;
                
            case 'execute_action':
                return [
                    'step_id' => $step->id,
                    'script_path' => $step->script_path
                ];
                
            case 'display_text':
                return [
                    'step_id' => $step->id
                ];
                
            case 'watch_video':
                return [
                    'step_id' => $step->id,
                    'video_watched' => true
                ];
                
            case 'manual':
                $this->warn("Manual verification steps cannot be retried automatically.");
                return null;
                
            default:
                $this->warn("Unknown verifier type: {$verifierType}");
                return null;
        }
    }

    protected function retryVerification(QuestStep $step, QuestStepCompletion $completion, User $user)
    {
        try {
            $this->info("Retrying verification...");
            
            Auth::login($user);
            
            $verifierType = $this->mapToVerifierType($step);
            $this->line("Mapped verifier type: {$verifierType}");
            $verifier = $this->verificationFactory->make($verifierType);
            
            $inputs = $this->prepareInputsForRetry($step, $completion);
            
            if (!$inputs) {
                $this->warn("Cannot automatically retry this step type. Manual intervention required.");
                return;
            }

            $result = $verifier->verify($step->id, $inputs);
            
            $this->info("Verification completed!");
            $this->line("Success: " . ($result->success ? 'YES' : 'NO'));
            $this->line("Status: {$result->status}");
            $this->line("Message: {$result->message}");
            
            if ($result->proof) {
                $this->line("New Proof Data:");
                $this->line(json_encode($result->proof, JSON_PRETTY_PRINT));
            }
            
        } catch (\Exception $e) {
            $this->error("Error during retry: " . $e->getMessage());
            $this->line("Stack trace: " . $e->getTraceAsString());
        }
    }

    protected function performCombinedAnalysis(string $scriptApiUrl, array $params)
    {
        $question = $params['question'];
        $imageUrl = $params['imageUrl'];
        $text = $params['text'];
        $originalAiScript = $params['original_ai_script'] ?? 'OpenAIQueryScript';

        Log::info('QuestStepRetry: Starting combined analysis', [
            'question' => $question,
            'has_image' => !empty($imageUrl),
            'has_text' => !empty($text),
            'original_script' => $originalAiScript
        ]);

        $imageResult = null;
        $textResult = null;

        // 1. Image Analysis
        if ($imageUrl) {
            $this->line("📷 STEP 1: Analyzing image...");
            $this->line("URL: {$scriptApiUrl}/api/scripts/OpenAIImageQueryScript");
            
            $imageParams = [
                'question' => $question,
                'imageUrl' => $imageUrl
            ];
            
            $this->line("Image Parameters:");
            $this->line(json_encode($imageParams, JSON_PRETTY_PRINT));

            try {
                Log::info('QuestStepRetry: Image analysis request', [
                    'url' => "{$scriptApiUrl}/api/scripts/OpenAIImageQueryScript",
                    'params' => $imageParams
                ]);

                $imageResponse = Http::post("{$scriptApiUrl}/api/scripts/OpenAIImageQueryScript", $imageParams);
                
                Log::info('QuestStepRetry: Image analysis response', [
                    'status' => $imageResponse->status(),
                    'response' => $imageResponse->json()
                ]);

                if ($imageResponse->successful()) {
                    $imageResult = $imageResponse->json();
                    $this->line("📷 Image Analysis Result:");
                    $this->line(json_encode($imageResult, JSON_PRETTY_PRINT));
                } else {
                    $this->warn("📷 Image analysis failed: " . $imageResponse->body());
                    Log::warning('QuestStepRetry: Image analysis failed', ['error' => $imageResponse->body()]);
                }
            } catch (\Exception $e) {
                $this->warn("📷 Image analysis exception: " . $e->getMessage());
                Log::error('QuestStepRetry: Image analysis exception', ['error' => $e->getMessage()]);
            }
        }

        // 2. Text Analysis  
        if ($text) {
            $this->line("");
            $this->line("📝 STEP 2: Analyzing text...");
            $this->line("URL: {$scriptApiUrl}/api/scripts/{$originalAiScript}");
            
            $textParams = [
                'question' => $question,
                'text' => $text
            ];
            
            $this->line("Text Parameters:");
            $this->line(json_encode($textParams, JSON_PRETTY_PRINT));

            try {
                Log::info('QuestStepRetry: Text analysis request', [
                    'url' => "{$scriptApiUrl}/api/scripts/{$originalAiScript}",
                    'params' => $textParams
                ]);

                $textResponse = Http::post("{$scriptApiUrl}/api/scripts/{$originalAiScript}", $textParams);
                
                Log::info('QuestStepRetry: Text analysis response', [
                    'status' => $textResponse->status(),
                    'response' => $textResponse->json()
                ]);

                if ($textResponse->successful()) {
                    $textResult = $textResponse->json();
                    $this->line("📝 Text Analysis Result:");
                    $this->line(json_encode($textResult, JSON_PRETTY_PRINT));
                } else {
                    $this->warn("📝 Text analysis failed: " . $textResponse->body());
                    Log::warning('QuestStepRetry: Text analysis failed', ['error' => $textResponse->body()]);
                }
            } catch (\Exception $e) {
                $this->warn("📝 Text analysis exception: " . $e->getMessage());
                Log::error('QuestStepRetry: Text analysis exception', ['error' => $e->getMessage()]);
            }
        }

        // 3. Combined Decision
        $this->line("");
        $this->info("🎯 COMBINED DECISION:");
        
        $imageSuccess = $imageResult && 
                       ($imageResult['result'] === true || 
                        $imageResult['result'] === 'success' || 
                        $imageResult['result'] === 1);
                        
        $textSuccess = $textResult && 
                      ($textResult['result'] === true || 
                       $textResult['result'] === 'success' || 
                       $textResult['result'] === 1);

        $this->line("📷 Image Result: " . ($imageSuccess ? 'PASS' : ($imageResult ? 'FAIL' : 'N/A')));
        if ($imageResult && isset($imageResult['message'])) {
            $this->line("   📷 Message: {$imageResult['message']}");
        }
        
        $this->line("📝 Text Result:  " . ($textSuccess ? 'PASS' : ($textResult ? 'FAIL' : 'N/A')));
        if ($textResult && isset($textResult['message'])) {
            $this->line("   📝 Message: {$textResult['message']}");
        }

        $combinedSuccess = $imageSuccess || $textSuccess;
        
        $this->line("");
        if ($combinedSuccess) {
            $this->info("✅ FINAL RESULT: PASS");
            $this->line("🎯 Logic: At least one analysis passed (Image OR Text)");
        } else {
            $this->error("❌ FINAL RESULT: FAIL");
            $this->line("🎯 Logic: Both analyses failed");
        }

        // Build detailed message
        $message = $this->buildCombinedMessage($imageResult, $textResult, $combinedSuccess);
        $this->line("Combined Message: {$message}");

        // Log final result
        Log::info('QuestStepRetry: Combined analysis completed', [
            'image_success' => $imageSuccess,
            'text_success' => $textSuccess,
            'combined_success' => $combinedSuccess,
            'final_message' => $message
        ]);
    }

    protected function buildCombinedMessage(?array $imageResult, ?array $textResult, bool $combinedSuccess): string
    {
        if ($combinedSuccess) {
            $reasons = [];
            if ($imageResult && ($imageResult['result'] === true || $imageResult['result'] === 'success')) {
                $reasons[] = "image analysis passed";
            }
            if ($textResult && ($textResult['result'] === true || $textResult['result'] === 'success')) {
                $reasons[] = "text analysis passed";
            }
            return "Verification successful: " . implode(' and ', $reasons) . ".";
        } else {
            $failures = [];
            if ($imageResult) {
                $failures[] = "Image: " . ($imageResult['message'] ?? 'failed');
            }
            if ($textResult) {
                $failures[] = "Text: " . ($textResult['message'] ?? 'failed');
            }
            return "Both analyses failed. " . implode(' | ', $failures);
        }
    }

    protected function performDirectCombinedVerification(QuestStep $step, QuestStepCompletion $completion, User $user, Tweet $tweet, array $proofs)
    {
        $this->info("🎯 PERFORMING DIRECT COMBINED VERIFICATION");
        
        $prompt = $proofs['prompt'] ?? '';
        $originalAiScript = $proofs['ai_script'] ?? 'OpenAIQueryScript';
        $scriptApiUrl = config('services.verification.base_url');
        
        $imageResult = null;
        $textResult = null;

        // Get first image
        $media = is_array($tweet->media) ? $tweet->media : json_decode($tweet->media, true);
        $imageUrl = null;
        foreach ($media as $mediaItem) {
            if (($mediaItem['type'] ?? '') === 'photo' && !empty($mediaItem['url'])) {
                $imageUrl = $mediaItem['url'];
                break;
            }
        }

        // 1. Image Analysis
        if ($imageUrl) {
            $this->line("📷 Analyzing image: " . $imageUrl);
            
            $imageParams = [
                'question' => $prompt,
                'imageUrl' => $imageUrl
            ];

            try {
                $imageResponse = Http::post("{$scriptApiUrl}/api/scripts/OpenAIImageQueryScript", $imageParams);
                
                if ($imageResponse->successful()) {
                    $imageResult = $imageResponse->json();
                    $this->line("📷 Image Result: " . json_encode($imageResult));
                }
            } catch (\Exception $e) {
                $this->warn("📷 Image analysis failed: " . $e->getMessage());
            }
        }

        // 2. Text Analysis
        if ($tweet->content) {
            $this->line("📝 Analyzing text: " . substr($tweet->content, 0, 100) . "...");
            
            $textParams = [
                'question' => $prompt,
                'text' => $tweet->content
            ];

            try {
                $textResponse = Http::post("{$scriptApiUrl}/api/scripts/{$originalAiScript}", $textParams);
                
                if ($textResponse->successful()) {
                    $textResult = $textResponse->json();
                    $this->line("📝 Text Result: " . json_encode($textResult));
                }
            } catch (\Exception $e) {
                $this->warn("📝 Text analysis failed: " . $e->getMessage());
            }
        }

        // 3. Combined Decision
        $imageSuccess = $imageResult && ($imageResult['result'] === 'success' || $imageResult['result'] === true);
        $textSuccess = $textResult && ($textResult['result'] === 'success' || $textResult['result'] === true);
        $combinedSuccess = $imageSuccess || $textSuccess;

        $this->line("");
        $this->info("🎯 COMBINED DECISION:");
        $this->line("📷 Image: " . ($imageSuccess ? 'PASS' : ($imageResult ? 'FAIL' : 'N/A')));
        $this->line("📝 Text:  " . ($textSuccess ? 'PASS' : ($textResult ? 'FAIL' : 'N/A')));
        $this->line("🎯 Final: " . ($combinedSuccess ? 'PASS (at least one passed)' : 'FAIL (both failed)'));

        // Update completion using QuestStateMachine
        $questStateMachine = new QuestStateMachine(new ReputationCalculator());
        
        $updatedProofs = $proofs;
        $updatedProofs['combined_analysis'] = [
            'image_result' => $imageResult,
            'text_result' => $textResult,
            'final_result' => $combinedSuccess
        ];

        if ($combinedSuccess) {
            $message = $this->buildCombinedMessage($imageResult, $textResult, $combinedSuccess);
            $updatedProofs['comment'] = $message;
            
            $questStateMachine->moveToState(
                $step->id,
                $user->id,
                'completed',
                $updatedProofs
            );
            $this->info("✅ Step completed via combined analysis!");
        } else {
            $message = $this->buildCombinedMessage($imageResult, $textResult, $combinedSuccess);
            $updatedProofs['comment'] = $message;
            
            $questStateMachine->moveToState(
                $step->id,
                $user->id,
                'locked',
                $updatedProofs
            );
            $this->warn("❌ Step locked - both analyses failed.");
        }

        // Show final status
        $completion->refresh();
        $this->line("Final Status: " . strtoupper($completion->status));
        $this->line("Message: {$message}");
    }
}
