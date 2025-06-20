<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\QuestActivityLog;
use App\Models\QuestActivity;
use App\Services\MvpApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ReputationSyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'reputation:sync 
                            {--user= : Sync logs for a specific user ID only}
                            {--afns= : Sync logs for a specific user by AFNS}
                            {--hours=24 : Only retry logs older than this many hours}
                            {--dry-run : Show what would be synced without actually syncing}
                            {--force : Force sync even if newer logs exist}';

    /**
     * The console command description.
     */
    protected $description = 'Retry sending failed QuestActivityLog entries to the MVP API';

    protected MvpApiService $mvpApiService;

    /**
     * Create a new command instance.
     */
    public function __construct(MvpApiService $mvpApiService)
    {
        parent::__construct();
        $this->mvpApiService = $mvpApiService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting MVP API Sync Process...');
        
        $userId = $this->option('user');
        $afnsHandle = $this->option('afns');
        $maxAgeHours = (int)$this->option('hours');
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        // Determine user scope
        $targetUserIds = $this->determineUserScope($userId, $afnsHandle);
        $userScope = $this->getUserScopeDescription($userId, $afnsHandle, $targetUserIds);

        $this->info("Syncing logs for {$userScope} (older than {$maxAgeHours} hours)");
        
        if ($dryRun) {
            $this->warn("DRY RUN MODE - No actual syncing will be performed");
        }

        // Find pending logs
        $pendingLogs = $this->findPendingLogs($targetUserIds, $maxAgeHours);
        
        if ($pendingLogs->isEmpty()) {
            $this->info('✓ No pending logs found for sync');
            return Command::SUCCESS;
        }

        $this->info("Found {$pendingLogs->count()} potential logs to sync");

        // Process logs
        $results = $this->processLogs($pendingLogs, $dryRun, $force);
        
        // Show summary
        $this->showSummary($results, $dryRun);

        return Command::SUCCESS;
    }

    /**
     * Determine which users to sync
     */
    private function determineUserScope($userId, $afnsHandle): ?array
    {
        if ($userId && $afnsHandle) {
            $this->error('Please provide either --user or --afns, not both.');
            exit(Command::FAILURE);
        }

        if ($userId) {
            return [$userId];
        }

        if ($afnsHandle) {
            $userIds = User::where('afns', $afnsHandle)->pluck('id')->toArray();
            if (empty($userIds)) {
                $this->warn("No user found with AFNS handle: {$afnsHandle}");
                exit(Command::SUCCESS);
            }
            return $userIds;
        }

        return null; // All users
    }

    /**
     * Get user scope description
     */
    private function getUserScopeDescription($userId, $afnsHandle, $targetUserIds): string
    {
        if ($userId) {
            return "user ID: {$userId}";
        }
        if ($afnsHandle) {
            return "user(s) with AFNS handle: {$afnsHandle} (IDs: " . implode(', ', $targetUserIds) . ")";
        }
        return "all users";
    }

    /**
     * Find logs that need to be synced
     */
    private function findPendingLogs(?array $targetUserIds, int $maxAgeHours)
    {
        $cutoffDate = Carbon::now()->subHours($maxAgeHours);

        $query = QuestActivityLog::whereNull('sent_to_api_at')
            ->where('created_at', '<=', $cutoffDate)
            ->with(['user', 'activity']);

        if ($targetUserIds !== null) {
            $query->whereIn('user_id', $targetUserIds);
        }

        return $query->orderBy('user_id')
            ->orderBy('activity_id')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Process logs for syncing
     */
    private function processLogs($pendingLogs, bool $dryRun, bool $force): array
    {
        $results = [
            'attempted' => 0,
            'succeeded' => 0,
            'skipped' => 0,
            'failed' => 0,
            'errors' => []
        ];

        // Group logs by user and activity to process efficiently
        $groupedLogs = $pendingLogs->groupBy(['user_id', 'activity_id']);

        foreach ($groupedLogs as $userId => $activities) {
            foreach ($activities as $activityId => $logsForActivity) {
                
                if (!$force) {
                    // Check if a newer log for this user/activity was already sent
                    $latestSentLog = QuestActivityLog::where('user_id', $userId)
                        ->where('activity_id', $activityId)
                        ->whereNotNull('sent_to_api_at')
                        ->orderBy('created_at', 'desc')
                        ->first();

                    // Skip older logs if newer ones were already sent
                    $logsForActivity = $logsForActivity->filter(function ($log) use ($latestSentLog) {
                        return !$latestSentLog || $log->created_at >= $latestSentLog->created_at;
                    });
                }

                // Process each log
                foreach ($logsForActivity as $logEntry) {
                    $result = $this->processSingleLog($logEntry, $dryRun);
                    
                    $results['attempted']++;
                    $results[$result['status']]++;
                    
                    if ($result['status'] === 'failed') {
                        $results['errors'][] = $result['error'];
                    }

                    // Break after first success in this group (unless force mode)
                    if (!$force && $result['status'] === 'succeeded') {
                        break;
                    }
                }
            }
        }

        return $results;
    }

    /**
     * Process a single log entry
     */
    private function processSingleLog($logEntry, bool $dryRun): array
    {
        $user = $logEntry->user;
        $activity = $logEntry->activity;

        // Validate required data
        if (!$user || !$user->wallet_address || $user->wallet_address === 'Not connected') {
            $this->warn("Skipping Log ID: {$logEntry->id} - Invalid wallet address");
            return ['status' => 'skipped', 'reason' => 'Invalid wallet address'];
        }

        if (!$activity || !$activity->identifier) {
            $this->warn("Skipping Log ID: {$logEntry->id} - Invalid activity identifier");
            return ['status' => 'skipped', 'reason' => 'Invalid activity identifier'];
        }

        $this->line("Processing Log ID: {$logEntry->id} (User: {$user->id}, Activity: {$activity->id})");

        if ($dryRun) {
            $this->info("  [DRY RUN] Would sync: wallet={$user->wallet_address}, activity={$activity->identifier}, score={$logEntry->score}");
            return ['status' => 'succeeded'];
        }

        // Attempt to send to API
        try {
            $success = $this->mvpApiService->sendScore(
                walletAddress: $user->wallet_address,
                activityIdentifier: $activity->identifier,
                score: (float)$logEntry->score,
                logId: $logEntry->id
            );

            if ($success) {
                $this->mvpApiService->markLogAsSent($logEntry);
                $this->info("  ✓ Successfully synced Log ID: {$logEntry->id}");
                return ['status' => 'succeeded'];
            } else {
                $this->error("  ✗ Failed to sync Log ID: {$logEntry->id}");
                return ['status' => 'failed', 'error' => "API call failed for log {$logEntry->id}"];
            }
        } catch (\Exception $e) {
            $this->error("  ✗ Exception syncing Log ID: {$logEntry->id} - {$e->getMessage()}");
            return ['status' => 'failed', 'error' => "Exception: {$e->getMessage()}"];
        }
    }

    /**
     * Show sync summary
     */
    private function showSummary(array $results, bool $dryRun): void
    {
        $this->newLine();
        $this->info("=== SYNC SUMMARY ===");
        
        if ($dryRun) {
            $this->warn("DRY RUN RESULTS:");
        }
        
        $this->line("Attempted: {$results['attempted']}");
        $this->line("Succeeded: {$results['succeeded']}");
        $this->line("Skipped: {$results['skipped']}");
        $this->line("Failed: {$results['failed']}");

        if (!empty($results['errors'])) {
            $this->newLine();
            $this->warn("Errors encountered:");
            foreach (array_unique($results['errors']) as $error) {
                $this->line("• {$error}");
            }
        }

        if ($results['succeeded'] > 0) {
            $this->newLine();
            $this->info("✓ Sync completed successfully!");
            
            if (!$dryRun) {
                $this->line("Consider running: php artisan reputation:reconcile");
            }
        } elseif ($results['attempted'] === 0) {
            $this->info("✓ No logs needed syncing");
        } else {
            $this->warn("⚠️  Some issues were encountered. Check logs for details.");
        }
    }
} 