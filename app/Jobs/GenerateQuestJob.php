<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class GenerateQuestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes timeout
    public $tries = 3;

    protected $arguments;

    /**
     * Create a new job instance.
     */
    public function __construct(array $arguments)
    {
        $this->arguments = $arguments;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info('GenerateQuestJob: Starting quest generation', $this->arguments);

            // Execute command using Artisan facade
            $exitCode = Artisan::call('reputation:quests-generate-daily', $this->arguments);
            
            // Get command output
            $output = Artisan::output();
            
            Log::info('GenerateQuestJob: Command completed', [
                'exit_code' => $exitCode,
                'output' => $output
            ]);
            
            if ($exitCode === 0) {
                // Extract quest name/ID from output if possible
                $questInfo = '';
                if (preg_match('/Successfully generated daily quest: (.+) \(ID: (\d+)\)/', $output, $matches)) {
                    $questInfo = " - {$matches[1]} (ID: {$matches[2]})";
                }
                
                Log::info('GenerateQuestJob: Quest generation completed successfully' . $questInfo);
                
                // TODO: Optionally send notification to admin user
                // You can implement notification logic here
                
            } else {
                // Extract error message from output
                $errorMessage = 'Failed to generate daily quest.';
                if (preg_match('/❌ (.+)/', $output, $matches)) {
                    $errorMessage = $matches[1];
                }
                
                Log::error('GenerateQuestJob: Quest generation failed', ['error' => $errorMessage]);
                
                // Fail the job to trigger retry mechanism
                throw new \Exception('Quest generation failed: ' . $errorMessage);
            }

        } catch (\Exception $e) {
            Log::error('GenerateQuestJob: Exception occurred', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Re-throw to trigger retry mechanism
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('GenerateQuestJob: Job failed permanently', [
            'error' => $exception->getMessage(),
            'arguments' => $this->arguments
        ]);
        
        // TODO: Send notification to admin about failed job
        // You can implement notification logic here
    }
}
