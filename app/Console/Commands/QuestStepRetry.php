<?php

namespace App\Console\Commands;

use App\Models\QuestStep;
use App\Models\QuestStepCompletion;
use App\Models\User;
use App\Models\Tweet;
use App\RepScore\Verification\VerificationFactory;
use App\RepScore\Verification\Handlers\ApiActionVerificationHandler;
use App\Services\QuestStateMachine;
use App\Services\ReputationCalculator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class QuestStepRetry extends Command
{
    protected $signature = 'quest:step-retry 
                            {step_id : The ID of the quest step}
                            {user_id? : The ID of the user (optional, will prompt if not provided)}
                            {--unlock : Force unlock locked step}
                            {--dry-run : Show what would happen without making changes}
                            {--show-failures : Show detailed failure information}
                            {--call-api : Directly call verification API to see current response}
                            {--show-logs : Show recent log entries for this step}
                            {--check-all : Show all completion records for this step and user}
                            {--process-autopending : Run the autopending tweets processing job}
                            {--force-process : Force process this specific completion even if not autopending}';

    protected $description = 'Retry quest step verification and show why it failed';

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

        if ($this->option('show-failures')) {
            $this->displayFailureDetails($completion);
        }

        if ($this->option('call-api')) {
            $this->callVerificationAPI($step, $completion);
        }

        if ($this->option('show-logs')) {
            $this->showLogEntries($step, $user);
        }

        if ($this->option('check-all')) {
            $this->checkAllCompletions($step, $user);
        }

        if ($this->option('process-autopending')) {
            $this->processAutopendingTweets();
        }

        if ($this->option('force-process')) {
            $this->forceProcessCompletion($step, $completion, $user);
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
        $infoOnlyOptions = $this->option('call-api') || $this->option('show-logs') || 
                          $this->option('check-all') || $this->option('process-autopending') ||
                          $this->option('force-process');
        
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
        $this->line("Quest: {$step->quest->name} (ID: {$step->quest->id})");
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
            $this->line("API Response: {$proofs['comment']}");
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

        // Raw proof data
        $this->line("Raw Proof Data:");
        $this->line(json_encode($proofs, JSON_PRETTY_PRINT));
        $this->line("");
    }

    protected function retryVerification(QuestStep $step, QuestStepCompletion $completion, User $user)
    {
        try {
            $this->info("Retrying verification...");
            
            // Set auth context
            Auth::login($user);
            
            // Get the appropriate verifier based on script_path and validation_type
            $verifierType = $this->mapToVerifierType($step);
            $this->line("Mapped verifier type: {$verifierType}");
            $verifier = $this->verificationFactory->make($verifierType);
            
            // Prepare inputs based on step type and existing proofs
            $inputs = $this->prepareInputsForRetry($step, $completion);
            
            if (!$inputs) {
                $this->warn("Cannot automatically retry this step type. Manual intervention required.");
                return;
            }

            // Perform verification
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

    protected function mapToVerifierType(QuestStep $step): string
    {
        // If validation_type is already a known verifier type, use it directly
        if ($step->validation_type === 'manual') {
            return 'manual';
        }

        $scriptPath = $step->script_path;
        
        // Map script_path to verifier type based on existing logic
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

        $quizScripts = [
            'CardanoBasicsQuiz', 'StakingBasicsQuiz', 'SecurityQuiz', 'DecentralizationQuiz'
        ];

        $displayTextScripts = [
            'IntroductionToCardano', 'WhatIsStaking', 'SecurityBestPractices'
        ];

        $videoScripts = [
            'CardanoOverviewVideo', 'StakingExplanationVideo', 'WalletSetupVideo'
        ];
        
        // Determine verifier type
        if (in_array($scriptPath, $formBasedScripts)) {
            return 'input_fields';
        }
        
        if (in_array($scriptPath, $actionScripts)) {
            return 'execute_action';
        }
        
        if (in_array($scriptPath, $quizScripts) || stripos($scriptPath, 'quiz') !== false) {
            return 'quiz';
        }
        
        if (in_array($scriptPath, $displayTextScripts) || 
            stripos($scriptPath, 'introduction') !== false ||
            stripos($scriptPath, 'explanation') !== false ||
            stripos($scriptPath, 'overview') !== false) {
            return 'display_text';
        }
        
        if (in_array($scriptPath, $videoScripts) || stripos($scriptPath, 'video') !== false) {
            return 'watch_video';
        }
        
        // Default fallback based on validation_type
        if ($step->validation_type === 'script') {
            return 'input_fields'; // Most "script" types are form-based
        }
        
        return 'manual'; // Safe fallback
    }

    protected function prepareInputsForRetry(QuestStep $step, QuestStepCompletion $completion): ?array
    {
        $proofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
        $verifierType = $this->mapToVerifierType($step);
        
        switch ($verifierType) {
            case 'quiz':
                // For quiz, we need to ask for answers again
                $this->warn("Quiz steps require manual input. Please use the web interface to retry.");
                return null;
                
            case 'input_fields':
                // FormVerifier expects 'inputs' key
                if (isset($proofs['inputs'])) {
                    return [
                        'inputs' => $proofs['inputs'],
                        'script_path' => $step->script_path
                    ];
                }
                
                // If no stored inputs, try to get from existing proofs structure
                if ($proofs && !isset($proofs['inputs'])) {
                    // Sometimes proofs are stored directly without 'inputs' wrapper
                    return [
                        'inputs' => $proofs,
                        'script_path' => $step->script_path
                    ];
                }
                
                $this->warn("No form inputs found in proofs to retry with.");
                return null;
                
            case 'execute_action':
                // ActionVerifier expects 'step_id' and 'script_path'
                return [
                    'step_id' => $step->id,
                    'script_path' => $step->script_path
                ];
                
            case 'display_text':
                // DisplayTextVerifier doesn't need additional inputs
                return [
                    'step_id' => $step->id
                ];
                
            case 'watch_video':
                // VideoVerifier might need video completion proof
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

        $this->line("API URL: {$scriptApiUrl}/api/scripts/{$step->script_path}");
        $this->line("Parameters:");
        $this->line(json_encode($proofs, JSON_PRETTY_PRINT));

        try {
            // For tweet_verification, we need to prepare special params
            if ($step->script_path === 'tweet_verification' && isset($proofs['ai_script'])) {
                $tweetUrl = $proofs['tweet_url'] ?? '';
                $prompt = $proofs['prompt'] ?? '';
                $aiScript = $proofs['ai_script'] ?? '';

                // Extract tweet ID from URL
                if (preg_match('/status\/(\d+)/', $tweetUrl, $matches)) {
                    $tweetId = $matches[1];
                    $this->line("Tweet ID: {$tweetId}");

                    // Try to fetch tweet content from database first
                    $tweet = \App\Models\Tweet::where('tweet_id', $tweetId)->first();
                    
                    if ($tweet && $tweet->content) {
                        $this->line("Found tweet in database: " . substr($tweet->content, 0, 100) . "...");
                        $tweetContent = $tweet->content;
                    } else {
                        $this->warn("Tweet not found in database. This might be why verification failed.");
                        
                        // Try to call the VerificationController endpoint that handles Twitter API
                        $this->line("Attempting to fetch tweet via internal API...");
                        
                        try {
                            $internalApiUrl = config('app.url') . '/api/verify-tweet-external';
                            $internalResponse = Http::post($internalApiUrl, [
                                'tweet_url' => $tweetUrl,
                                'prompt' => $prompt,
                                'ai_script' => $aiScript
                            ]);
                            
                            if ($internalResponse->successful()) {
                                $this->line("Internal API Response:");
                                $this->line(json_encode($internalResponse->json(), JSON_PRETTY_PRINT));
                                return; // We got the full response through internal API
                            } else {
                                $this->warn("Internal API failed: " . $internalResponse->body());
                                $tweetContent = "Tweet content could not be fetched"; // Placeholder
                            }
                        } catch (\Exception $e) {
                            $this->warn("Could not call internal API: " . $e->getMessage());
                            $tweetContent = "Tweet content could not be fetched"; // Placeholder
                        }
                    }

                    $apiParams = [
                        'text' => $tweetContent,
                        'question' => $prompt,
                    ];

                    $this->line("Calling AI Script: {$aiScript}");
                    $response = Http::post("{$scriptApiUrl}/api/scripts/{$aiScript}", $apiParams);
                } else {
                    $this->error("Invalid tweet URL format: {$tweetUrl}");
                    return;
                }
            } else {
                // Generic API call
                $response = Http::post("{$scriptApiUrl}/api/scripts/{$step->script_path}", $proofs);
            }

            $this->info("=== API RESPONSE ===");
            $this->line("Status: {$response->status()}");
            
            if ($response->successful()) {
                $responseData = $response->json();
                $this->line("Response:");
                $this->line(json_encode($responseData, JSON_PRETTY_PRINT));

                // Check specific response fields
                if (isset($responseData['result'])) {
                    $this->line("Result: " . $responseData['result']);
                }
                if (isset($responseData['message'])) {
                    $this->line("Message: " . $responseData['message']);
                }
                if (isset($responseData['success'])) {
                    $this->line("Success: " . ($responseData['success'] ? 'YES' : 'NO'));
                }
            } else {
                $this->error("API call failed!");
                $this->line("Error: " . $response->body());
            }

        } catch (\Exception $e) {
            $this->error("Exception during API call: " . $e->getMessage());
        }

        $this->line("");
    }

    protected function showLogEntries(QuestStep $step, User $user)
    {
        $this->info("=== RECENT LOG ENTRIES ===");

        $logFile = storage_path('logs/laravel.log');
        
        if (!file_exists($logFile)) {
            $this->warn("Log file not found: {$logFile}");
            return;
        }

        $this->line("Searching for entries related to step {$step->id}, user {$user->id}, script {$step->script_path}...");

        try {
            // Read last 1000 lines of log file
            $lines = array_slice(file($logFile), -1000);
            $relevantLines = [];

            foreach ($lines as $line) {
                // Look for entries related to this step/user/script
                if (strpos($line, "step_id\": {$step->id}") !== false ||
                    strpos($line, "stepId\": {$step->id}") !== false ||
                    strpos($line, "user_id\": {$user->id}") !== false ||
                    strpos($line, "userId\": {$user->id}") !== false ||
                    strpos($line, $step->script_path) !== false ||
                    strpos($line, "ApiActionVerificationHandler") !== false ||
                    strpos($line, "FormVerifier") !== false) {
                    $relevantLines[] = trim($line);
                }
            }

            if (empty($relevantLines)) {
                $this->warn("No relevant log entries found.");
            } else {
                $this->line("Found " . count($relevantLines) . " relevant log entries:");
                $this->line("");
                
                foreach (array_slice($relevantLines, -10) as $line) {  // Show last 10 entries
                    // Try to extract timestamp and make it more readable
                    if (preg_match('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $line, $matches)) {
                        $timestamp = $matches[1];
                        $message = substr($line, strlen($matches[0]));
                        $this->line("[$timestamp]{$message}");
                    } else {
                        $this->line($line);
                    }
                    $this->line("");
                }
            }
        } catch (\Exception $e) {
            $this->error("Error reading log file: " . $e->getMessage());
        }

        $this->line("");
    }

    protected function checkAllCompletions(QuestStep $step, User $user)
    {
        $this->info("=== ALL COMPLETION RECORDS ===");

        // Check all completions for this step and user
        $completions = QuestStepCompletion::where('quest_step_id', $step->id)
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        if ($completions->isEmpty()) {
            $this->warn("No completion records found for step {$step->id} and user {$user->id}.");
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
                
                if ($completion->completed_at) {
                    $this->line("Completed At: {$completion->completed_at}");
                }

                if ($completion->proofs) {
                    $proofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
                    if (isset($proofs['comment'])) {
                        $this->line("AI Response: {$proofs['comment']}");
                    }
                }
                
                $this->line("---");
            }
        }

        // Check if there are multiple records (shouldn't happen normally)
        if ($completions->count() > 1) {
            $this->warn("WARNING: Found multiple completion records! This might indicate a data consistency issue.");
        }

        // Also check related completion records for similar steps
        $this->line("");
        $this->line("Checking for related quest completions...");
        
        $questCompletions = QuestStepCompletion::whereHas('questStep', function ($query) use ($step) {
                $query->where('quest_id', $step->quest_id);
            })
            ->where('user_id', $user->id)
            ->with('questStep')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        if ($questCompletions->isNotEmpty()) {
            $this->line("Recent completions for this quest:");
            foreach ($questCompletions as $completion) {
                $this->line("Step {$completion->quest_step_id} ({$completion->questStep->name}): {$completion->status} - {$completion->updated_at}");
            }
        }

        // Check for autopending records that might be stuck
        $autopendingCount = QuestStepCompletion::where('user_id', $user->id)
            ->where('status', 'autopending')
            ->whereHas('questStep', function ($query) {
                $query->where('script_path', 'tweet_verification');
            })
            ->count();

        if ($autopendingCount > 0) {
            $this->warn("Found {$autopendingCount} autopending tweet verification(s) for this user that might need processing.");
        }

        $this->line("");
    }

    protected function processAutopendingTweets()
    {
        $this->info("=== PROCESSING AUTOPENDING TWEETS ===");
        
        try {
            $this->call('tweets:process-autopending');
            $this->info("Autopending tweets processing completed.");
        } catch (\Exception $e) {
            $this->error("Error running autopending tweets processing: " . $e->getMessage());
        }
        
        $this->line("");
    }

    protected function forceProcessCompletion(QuestStep $step, ?QuestStepCompletion $completion, User $user)
    {
        $this->info("=== FORCE PROCESSING COMPLETION ===");

        if (!$completion) {
            $this->error("No completion record found to process.");
            return;
        }

        if ($step->script_path !== 'tweet_verification') {
            $this->error("Force processing only supports tweet_verification steps.");
            return;
        }

        $this->line("Processing Completion ID: {$completion->id}");
        $this->line("Step: {$step->id}, User: {$user->id}");
        $this->line("Current Status: {$completion->status}");

        if (!$completion->proofs) {
            $this->error("No proofs found in completion record.");
            return;
        }

        $proofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
        
        $tweetUrl = $proofs['tweet_url'] ?? '';
        $prompt = $proofs['prompt'] ?? '';
        $aiScript = $proofs['ai_script'] ?? '';

        if (!$tweetUrl || !$prompt || !$aiScript) {
            $this->error("Missing required proof data: tweet_url, prompt, or ai_script.");
            $this->line("Available proofs: " . json_encode($proofs));
            return;
        }

        // Extract tweet ID
        if (!preg_match('/status\/(\d+)/', $tweetUrl, $matches)) {
            $this->error("Could not extract tweet ID from URL: {$tweetUrl}");
            return;
        }

        $tweetId = $matches[1];
        $this->line("Tweet ID: {$tweetId}");

        // Check if tweet exists in database
        $tweet = Tweet::where('tweet_id', $tweetId)->first();

        if (!$tweet || empty($tweet->content)) {
            $this->warn("Tweet not found in database or has no content.");
            
            // Try to fetch tweet content via internal API
            try {
                $this->line("Attempting to fetch tweet content...");
                $internalApiUrl = config('app.url') . '/api/verify-tweet-external';
                $response = Http::post($internalApiUrl, [
                    'tweet_url' => $tweetUrl,
                    'prompt' => $prompt,
                    'ai_script' => $aiScript
                ]);

                if ($response->successful()) {
                    $this->info("Tweet fetched and processed via internal API:");
                    $this->line(json_encode($response->json(), JSON_PRETTY_PRINT));
                    return;
                } else {
                    $this->error("Failed to fetch tweet: " . $response->body());
                    return;
                }
            } catch (\Exception $e) {
                $this->error("Exception while fetching tweet: " . $e->getMessage());
                return;
            }
        }

        $this->line("Found tweet content: " . substr($tweet->content, 0, 100) . "...");

        // Now process the tweet using ApiActionVerificationHandler
        try {
            $handler = new ApiActionVerificationHandler();
            
            $params = [
                'script_path' => $aiScript,
                'text' => $tweet->content,
                'question' => $prompt
            ];

            $this->line("Calling verification handler...");
            $this->line("AI Script: {$aiScript}");
            $this->line("Question: {$prompt}");

            $result = $handler->verifyAction($params, $completion->id, $user);

            $this->info("=== VERIFICATION RESULT ===");
            $this->line("Result: " . ($result ? 'SUCCESS' : 'FAILED'));

            // Update completion status based on result
            $questStateMachine = new QuestStateMachine(new ReputationCalculator());
            
            if ($result) {
                $this->info("Moving step to completed state...");
                $questStateMachine->moveToState(
                    $step->id,
                    $user->id,
                    'completed',
                    $proofs
                );
                $this->info("Step completed successfully!");
            } else {
                $this->warn("Moving step to locked state...");
                $questStateMachine->moveToState(
                    $step->id,
                    $user->id,
                    'locked',
                    array_merge($proofs, ['comment' => 'Verification failed during force processing.'])
                );
                $this->warn("Step locked due to verification failure.");
            }

            // Show updated completion info
            $completion->refresh();
            $this->line("Updated Status: " . $completion->status);
            
            if ($completion->proofs) {
                $updatedProofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
                if (isset($updatedProofs['comment'])) {
                    $this->line("AI Response: " . $updatedProofs['comment']);
                }
            }

        } catch (\Exception $e) {
            $this->error("Exception during force processing: " . $e->getMessage());
            $this->line("Stack trace: " . $e->getTraceAsString());
        }

        $this->line("");
    }
}
