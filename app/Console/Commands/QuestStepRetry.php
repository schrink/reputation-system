<?php

namespace App\Console\Commands;

use App\Models\QuestStep;
use App\Models\QuestStepCompletion;
use App\Models\User;
use App\RepScore\Verification\VerificationFactory;
use App\Services\QuestStateMachine;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class QuestStepRetry extends Command
{
    protected $signature = 'quest:step-retry 
                            {step_id : The ID of the quest step}
                            {user_id? : The ID of the user (optional, will prompt if not provided)}
                            {--unlock : Force unlock locked step}
                            {--dry-run : Show what would happen without making changes}
                            {--show-failures : Show detailed failure information}';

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

        // Ask for retry confirmation
        if (!$this->option('dry-run')) {
            if ($this->confirm('Do you want to retry the verification?')) {
                $this->retryVerification($step, $completion, $user);
            }
        } else {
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
            
            // Get the appropriate verifier
            $verifier = $this->verificationFactory->make($step->validation_type);
            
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

    protected function prepareInputsForRetry(QuestStep $step, QuestStepCompletion $completion): ?array
    {
        $proofs = is_array($completion->proofs) ? $completion->proofs : json_decode($completion->proofs, true);
        
        switch ($step->validation_type) {
            case 'quiz':
                // For quiz, we need to ask for answers again
                $this->warn("Quiz steps require manual input. Please use the web interface to retry.");
                return null;
                
            case 'form':
                if (isset($proofs['inputs'])) {
                    return [
                        'inputs' => $proofs['inputs'],
                        'script_path' => $step->script_path
                    ];
                }
                return null;
                
            case 'action':
                return [
                    'step_id' => $step->id,
                    'script_path' => $step->script_path
                ];
                
            default:
                $this->warn("Unknown validation type: {$step->validation_type}");
                return null;
        }
    }
}
