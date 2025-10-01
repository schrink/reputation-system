<?php

namespace Tests\Feature;

use App\Models\QuestStep;
use App\Models\QuestStepCompletion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessManualVerificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_processes_pending_verifications()
    {
        // Create a test user
        $user = User::factory()->create();
        
        // Create a test quest step
        $questStep = QuestStep::factory()->create();
        
        // Create a pending step completion
        $completion = QuestStepCompletion::create([
            'quest_step_id' => $questStep->id,
            'user_id' => $user->id,
            'status' => 'pending',
            'proofs' => ['test_proof' => 'value'],
        ]);
        
        // Create a non-pending step completion that shouldn't be affected
        $otherCompletion = QuestStepCompletion::create([
            'quest_step_id' => $questStep->id,
            'user_id' => $user->id,
            'status' => 'not_started',
            'proofs' => ['test_proof' => 'value'],
        ]);
        
        // Run the command
        $this->artisan('reputation:quests-process-manual')
            ->expectsOutput("Found 1 pending manual verifications to process.")
            ->expectsOutput("Approved completion ID: {$completion->id}")
            ->expectsOutput("Completed processing 1 manual verifications.")
            ->assertExitCode(0);
        
        // Verify the pending completion is now marked as completed
        $this->assertDatabaseHas('quest_step_completions', [
            'id' => $completion->id,
            'status' => 'completed',
        ]);
        
        // Verify the non-pending completion wasn't changed
        $this->assertDatabaseHas('quest_step_completions', [
            'id' => $otherCompletion->id,
            'status' => 'not_started',
        ]);
        
        // Verify the proofs were updated with auto-approval info
        $updatedCompletion = QuestStepCompletion::find($completion->id);
        $proofs = is_array($updatedCompletion->proofs) 
            ? $updatedCompletion->proofs 
            : json_decode($updatedCompletion->proofs, true);
            
        $this->assertTrue(isset($proofs['auto_approved']));
        $this->assertTrue($proofs['auto_approved']);
        $this->assertNotNull($proofs['auto_approved_at']);
    }
} 