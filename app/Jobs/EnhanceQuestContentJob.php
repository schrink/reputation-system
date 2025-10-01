<?php

namespace App\Jobs;

use App\Models\Quest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class EnhanceQuestContentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes timeout
    public $tries = 3;

    protected $questIds;
    protected $context;

    /**
     * Create a new job instance.
     */
    public function __construct(array $questIds, array $context)
    {
        $this->questIds = $questIds;
        $this->context = $context;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info('EnhanceQuestContentJob: Starting content enhancement', [
                'quest_count' => count($this->questIds),
                'context' => $this->context
            ]);

            // Build command arguments
            $arguments = [
                '--quest' => $this->questIds,
                '--text' => true, // Always enable text enhancement
                '--force' => true, // Force re-enhancement if already enhanced
            ];

            // Add enhancement options based on context
            if ($this->context['enhance_badges'] ?? false) {
                $arguments['--badge'] = true;
            }

            // Execute the enhance command
            $exitCode = Artisan::call('reputation:quests-enhance', $arguments);
            
            // Get command output
            $output = Artisan::output();
            
            Log::info('EnhanceQuestContentJob: Command completed', [
                'exit_code' => $exitCode,
                'output' => $output,
                'quest_ids' => $this->questIds
            ]);

            if ($exitCode === 0) {
                // Extract enhanced quest names from output if possible
                $questNames = [];
                if (preg_match_all('/✅ Enhanced:\s*(.+?)\s*\(/', $output, $matches)) {
                    $questNames = $matches[1];
                }

                Log::info('EnhanceQuestContentJob: Content enhancement completed', [
                    'enhanced_count' => count($questNames),
                    'total_quests' => count($this->questIds),
                    'quest_names' => $questNames
                ]);

                // TODO: Optionally send notification to admin user
                // You can implement notification logic here

            } else {
                // Extract error message from output
                $errorMessage = 'Failed to enhance quest content.';
                if (preg_match('/❌ (.+)/', $output, $matches)) {
                    $errorMessage = $matches[1];
                }

                Log::error('EnhanceQuestContentJob: Content enhancement failed', [
                    'error' => $errorMessage,
                    'quest_ids' => $this->questIds
                ]);

                // Fail the job to trigger retry mechanism
                throw new \Exception('Quest content enhancement failed: ' . $errorMessage);
            }

        } catch (\Exception $e) {
            Log::error('EnhanceQuestContentJob: Exception occurred', [
                'error' => $e->getMessage(),
                'quest_ids' => $this->questIds,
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
        Log::error('EnhanceQuestContentJob: Job failed permanently', [
            'error' => $exception->getMessage(),
            'quest_ids' => $this->questIds,
            'context' => $this->context
        ]);
        
        // TODO: Send notification to admin about failed job
        // You can implement notification logic here
    }
}
