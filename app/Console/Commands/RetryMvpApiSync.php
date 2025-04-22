<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\QuestActivityLog;
use App\Models\User;
use App\Models\QuestActivity;
use App\Services\MvpApiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class RetryMvpApiSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:retry-mvp-sync {--hours=24 : Only retry logs older than this many hours}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retry sending failed QuestActivityLog entries to the MVP API';

    // Inject the service
    public function __construct(protected MvpApiService $mvpApiService)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting MVP API Sync Retry Process...');
        $retryCount = 0;
        $successCount = 0;
        $skippedCount = 0;
        $errorCount = 0;

        // Find logs that haven't been sent and are older than X hours
        // We also need to group by user and activity to check the latest successful send
        $maxAgeHours = (int)$this->option('hours');
        $cutoffDate = Carbon::now()->subHours($maxAgeHours);

        $pendingLogs = QuestActivityLog::whereNull('sent_to_api_at')
            ->where('created_at', '<=', $cutoffDate)
            ->with(['user', 'activity']) // Eager load relationships
            ->orderBy('user_id')->orderBy('activity_id')->orderBy('created_at', 'desc') // Process latest attempt first per group
            ->get(); 

        if ($pendingLogs->isEmpty()) {
            $this->info('No pending logs found older than ' . $maxAgeHours . ' hours.');
            return Command::SUCCESS;
        }

        $this->info("Found {$pendingLogs->count()} potential logs to retry (older than {$maxAgeHours} hours).");

        // Group logs by user and activity to process efficiently
        $groupedLogs = $pendingLogs->groupBy(['user_id', 'activity_id']);

        foreach ($groupedLogs as $userId => $activities)
        {
            foreach ($activities as $activityId => $logsForActivity)
            {
                // Check if *any* later log for this user/activity was sent successfully
                $latestSentLog = QuestActivityLog::where('user_id', $userId)
                                    ->where('activity_id', $activityId)
                                    ->whereNotNull('sent_to_api_at')
                                    ->orderBy('created_at', 'desc')
                                    ->first();

                // Process the logs for this specific user/activity (latest first due to initial query order)
                foreach ($logsForActivity as $logEntry) {
                    
                    // Skip if a newer log for the same user/activity was already sent
                    if ($latestSentLog && $logEntry->created_at < $latestSentLog->created_at) {
                        $this->line("Skipping Log ID: {$logEntry->id} (User: {$userId}, Activity: {$activityId}) - Newer log already sent.");
                        $skippedCount++;
                        // Mark as skipped? Or just leave as unsent? For now, leave unsent.
                        // $logEntry->update(['sent_to_api_at' => Carbon::createFromTimestamp(0)]); // Example marker
                        continue; // Move to the next log entry for this group
                    }
                    
                    // --- Attempt to send --- 
                    $this->line("Attempting to send Log ID: {$logEntry->id} (User: {$userId}, Activity: {$activityId})");
                    $retryCount++;

                    // Ensure relationships are loaded (should be due to eager loading, but double-check)
                    $user = $logEntry->user;
                    $activity = $logEntry->activity;

                    if (!$user || !$user->wallet_address) {
                        $this->warn("Skipping Log ID: {$logEntry->id} - User or wallet address missing.");
                        $errorCount++;
                        continue;
                    }
                    if (!$activity || !$activity->identifier) {
                        $this->warn("Skipping Log ID: {$logEntry->id} - Activity or identifier missing.");
                        $errorCount++;
                        continue;
                    }

                    $success = $this->mvpApiService->sendScore(
                        walletAddress: $user->wallet_address,
                        activityIdentifier: $activity->identifier,
                        score: (float)$logEntry->score,
                        logId: $logEntry->id
                    );

                    if ($success) {
                        $this->mvpApiService->markLogAsSent($logEntry);
                        $successCount++;
                        // If this one succeeded, break the inner loop for this user/activity 
                        // as we don't need to retry older ones now.
                        $this->info("Success for Log ID: {$logEntry->id}. No retry needed for older logs in this group.");
                        break; 
                    } else {
                        $errorCount++;
                        // Error already logged by service
                        $this->error("Failed to send Log ID: {$logEntry->id}.");
                        // Continue to potentially try older logs if needed? 
                        // Or maybe stop for this user/activity after one failure?
                        // For now, let's continue to the next log in this group
                    }
                } // end loop for logs within one user/activity group
            } // end loop for activities per user
        } // end loop for users

        $this->info('MVP API Sync Retry Process Finished.');
        $this->info("Attempted: {$retryCount}, Succeeded: {$successCount}, Skipped (Newer Sent): {$skippedCount}, Errors/Skipped (Data Issue): {$errorCount}");

        return Command::SUCCESS;
    }
}
