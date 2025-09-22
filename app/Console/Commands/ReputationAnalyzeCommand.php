<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\QuestActivityLog;
use App\Models\QuestUserCompletion;
use App\Models\QuestStepCompletion;
use App\Models\Quest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReputationAnalyzeCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'reputation:analyze 
                            {--user= : Analyze logs for a specific user ID}
                            {--afns= : Analyze logs for a specific user by AFNS name}
                            {--unsent : Show only logs that were not sent to the API}
                            {--duplicates : Show only duplicate log entries}
                            {--summary : Show summary statistics only}
                            {--top= : Limit duplicates output to top N groups by count (e.g., 10)}
                            {--page=1 : Page number for duplicates pagination (works with --top)}';

    /**
     * The console command description.
     */
    protected $description = 'Analyze QuestActivityLog table for potential issues like unsent logs, duplicates, and data integrity problems';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting Reputation Log Analysis...');

        $userId = $this->option('user');
        $afnsHandle = $this->option('afns');
        $showUnsentOnly = $this->option('unsent');
        $showDuplicatesOnly = $this->option('duplicates');
        $summaryOnly = $this->option('summary');
        $topLimit = $this->option('top');
        $page = (int)($this->option('page') ?? 1);
        if ($page < 1) { $page = 1; }

        // Determine user scope
        $targetUserIds = $this->determineUserScope($userId, $afnsHandle);
        $userScope = $this->getUserScopeDescription($userId, $afnsHandle, $targetUserIds);

        $this->info("Analyzing logs for {$userScope}");

        // Run analyses based on options
        $results = [];
        
        if (!$showDuplicatesOnly) {
            $results['unsent'] = $this->analyzeUnsentLogs($targetUserIds);
        }
        
        if (!$showUnsentOnly) {
            $results['duplicates'] = $this->analyzeDuplicateLogs($targetUserIds, $topLimit, $page);
        }

        // Show summary or detailed results
        if ($summaryOnly) {
            $this->showSummary($results, $userScope);
        } else {
            $this->showDetailedResults($results);
        }

        return Command::SUCCESS;
    }

    /**
     * Determine which users to analyze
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
     * Get user scope description for logging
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
     * Analyze unsent logs
     */
    private function analyzeUnsentLogs(?array $targetUserIds): array
    {
        $this->line("\n--- Analyzing Unsent Logs ---");
        
        $query = QuestActivityLog::whereNull('sent_to_api_at');
        
        if ($targetUserIds !== null) {
            $query->whereIn('user_id', $targetUserIds);
        }

        $unsentLogs = $query->orderBy('user_id')->orderBy('created_at')->get([
            'id', 'user_id', 'activity_id', 'quest_id', 'points', 'score', 'weighted_score', 'source', 'created_at'
        ]);

        if ($unsentLogs->isEmpty()) {
            $this->info('✓ No unsent logs found');
            return ['count' => 0, 'logs' => []];
        }

        $this->warn("⚠️  Found {$unsentLogs->count()} unsent log entries:");
        
        if (!$this->option('summary')) {
            $this->table(
                ['Log ID', 'User ID', 'Activity ID', 'Quest ID', 'Source', 'Points', 'Score', 'W. Score', 'Created At'],
                $unsentLogs->map(function ($log) {
                    return [
                        $log->id,
                        $log->user_id,
                        $log->activity_id,
                        $log->quest_id ?? 'N/A',
                        $log->source,
                        $log->points,
                        round($log->score, 5),
                        round($log->weighted_score, 5),
                        $log->created_at->toDateTimeString(),
                    ];
                })
            );
        }

        return ['count' => $unsentLogs->count(), 'logs' => $unsentLogs->toArray()];
    }

    /**
     * Analyze duplicate logs
     */
    private function analyzeDuplicateLogs(?array $targetUserIds, $topLimit = null, int $page = 1): array
    {
        $this->line("\n--- Analyzing Duplicate Logs ---");

        $query = QuestActivityLog::select('user_id', 'activity_id', 'quest_id', DB::raw('COUNT(*) as count'))
            ->whereNotNull('quest_id')
            ->groupBy('user_id', 'activity_id', 'quest_id')
            ->having('count', '>', 1);

        if ($targetUserIds !== null) {
            $query->whereIn('user_id', $targetUserIds);
        }

        $query->orderByDesc('count');
        if (!is_null($topLimit) && is_numeric($topLimit) && (int)$topLimit > 0) {
            $limit = (int)$topLimit;
            $offset = ($page - 1) * $limit;
            $query->limit($limit)->offset($offset);
            $this->info("Showing duplicates page {$page} (size {$limit}) by count");
        }

        $duplicateGroups = $query->get();

        if ($duplicateGroups->isEmpty()) {
            $this->info('✓ No duplicate log entries found');
            return ['count' => 0, 'groups' => []];
        }

        $this->warn("⚠️  Found {$duplicateGroups->count()} user/activity/quest combinations with duplicate log entries:");

        if (!$this->option('summary')) {
            foreach ($duplicateGroups as $group) {
                $this->showDuplicateGroup($group);
            }
        }

        return ['count' => $duplicateGroups->count(), 'groups' => $duplicateGroups->toArray()];
    }

    /**
     * Show detailed information about a duplicate group
     */
    private function showDuplicateGroup($group): void
    {
        $this->line("\n--- Duplicate Group ---");
        $questTitle = optional(Quest::find($group->quest_id))->name ?? 'Unknown Title';
        $this->line("User ID: {$group->user_id}, Activity ID: {$group->activity_id}, Quest ID: {$group->quest_id} - {$questTitle} ({$group->count} entries)");

        // Show quest completion context
        $questCompletion = QuestUserCompletion::where('user_id', $group->user_id)
            ->where('quest_id', $group->quest_id)
            ->orderBy('created_at', 'desc')
            ->first();

        if ($questCompletion) {
            $status = $questCompletion->completed ? 'Completed' : 'Not Completed';
            $completedAt = $questCompletion->completed_at ? $questCompletion->completed_at->toDateTimeString() : 'N/A';
            $this->line("  Quest Status: {$status} at {$completedAt}");
        } else {
            $this->warn("  No quest completion record found");
        }

        // Show duplicate log entries
        $duplicateLogs = QuestActivityLog::where('user_id', $group->user_id)
            ->where('activity_id', $group->activity_id)
            ->where('quest_id', $group->quest_id)
            ->orderBy('created_at', 'asc')
            ->get(['id', 'quest_id', 'points', 'total_points', 'score', 'weighted_score', 'source', 'created_at', 'sent_to_api_at']);

        $this->table(
            ['Log ID', 'Quest ID', 'Quest Title', 'Source', 'Points', 'Total Pts', 'Score', 'W. Score', 'Created At', 'Sent At'],
            $duplicateLogs->map(function ($log) {
                $title = optional(Quest::find($log->quest_id))->name ?? 'Unknown Title';
                return [
                    $log->id,
                    $log->quest_id ?? 'N/A',
                    $title,
                    $log->source,
                    $log->points,
                    $log->total_points,
                    round($log->score, 5),
                    round($log->weighted_score, 5),
                    $log->created_at->toDateTimeString(),
                    $log->sent_to_api_at ? $log->sent_to_api_at->toDateTimeString() : 'NO',
                ];
            })
        );
    }

    /**
     * Show summary of analysis results
     */
    private function showSummary(array $results, string $userScope): void
    {
        $this->newLine();
        $this->info("=== REPUTATION LOG ANALYSIS SUMMARY ===");
        $this->info("Scope: {$userScope}");
        
        if (isset($results['unsent'])) {
            $count = $results['unsent']['count'];
            $status = $count > 0 ? "⚠️  {$count} unsent logs" : "✓ No unsent logs";
            $this->line("Unsent Logs: {$status}");
        }
        
        if (isset($results['duplicates'])) {
            $count = $results['duplicates']['count'];
            $status = $count > 0 ? "⚠️  {$count} duplicate groups" : "✓ No duplicates";
            $this->line("Duplicate Logs: {$status}");
        }

        // Recommendations
        if ((isset($results['unsent']) && $results['unsent']['count'] > 0) || 
            (isset($results['duplicates']) && $results['duplicates']['count'] > 0)) {
            
            $this->newLine();
            $this->warn("Recommendations:");
            
            if (isset($results['unsent']) && $results['unsent']['count'] > 0) {
                $this->line("• Run: php artisan reputation:sync --hours=48");
            }
            
            if (isset($results['duplicates']) && $results['duplicates']['count'] > 0) {
                $this->line("• Review duplicate entries manually");
                $this->line("• Consider running: php artisan reputation:reconcile");
            }
        } else {
            $this->newLine();
            $this->info("✓ All logs appear to be in good condition!");
        }
    }

    /**
     * Show detailed results
     */
    private function showDetailedResults(array $results): void
    {
        // Results are already displayed in individual methods
        $this->newLine();
        $this->info("Analysis completed. Use --summary flag for condensed output.");
    }
} 