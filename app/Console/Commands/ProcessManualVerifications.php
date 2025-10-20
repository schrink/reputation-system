<?php

namespace App\Console\Commands;

use App\Models\QuestStepCompletion;
use App\Services\QuestStateMachine;
use App\Services\ReputationCalculator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessManualVerifications extends Command
{
    protected $signature = 'reputation:quests-process-manual';
    protected $description = 'Automatically processes all pending manual verifications and marks them as completed';

    public function handle()
    {
		$completions = QuestStepCompletion::where('status', 'pending')
			->whereHas('questStep', function ($q) {
				$q->where('quest_id', '!=', 100);
			})
			->get();
            
        $count = $completions->count();
        $this->info("Found {$count} pending manual verifications to process.");
        
        if ($count === 0) {
            return;
        }

        $questStateMachine = new QuestStateMachine(new ReputationCalculator());
        
        foreach ($completions as $completion) {
            try {
                // Get the existing proofs
                $proofs = is_array($completion->proofs) 
                    ? $completion->proofs 
                    : json_decode($completion->proofs, true) ?? [];
                
                // Add automatic approval information to the proofs
                $proofs['auto_approved'] = true;
                $proofs['auto_approved_at'] = now()->toIso8601String();
                
                Log::info("Automatically approving manual verification", [
                    'completion_id' => $completion->id,
                    'user_id' => $completion->user_id,
                    'quest_step_id' => $completion->quest_step_id
                ]);
                
                // Move the step to completed state
                $questStateMachine->moveToState(
                    $completion->quest_step_id,
                    $completion->user_id,
                    'completed',
                    $proofs
                );
                
                $this->info("Approved completion ID: {$completion->id}");
            } catch (\Exception $e) {
                Log::error("Failed to process manual verification for completion ID: {$completion->id}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                $this->error("Error processing completion ID: {$completion->id} - {$e->getMessage()}");
            }
        }

        $this->info("Completed processing {$count} manual verifications.");
    }
} 