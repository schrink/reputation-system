<?php

namespace App\Console\Commands;

use App\Models\PointsByFilterEntry;
use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use App\Models\ReputationScoreCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// @todo still to test this. Not ready for deployment.
// @todo QuestStateMachine - update score -> make a new method which will update the points_by_filter_entries table.
class PopulatePointsByFilterEntries extends Command
{
    protected $signature = 'points:populate-filter-entries {--user=} {--dry-run} {--chunk-size=100}';
    protected $description = 'Populate the points_by_filter_entries table with initial data from quest activity logs';
    
    /**
     * Allowed date periods for filtering (configurable)
     * Only these periods will be processed for date-specific entries.
     * Relevant as timephramfilter on leaderboard page in which points were gained (get points gained in september2025, for example)
     */
    private array $allowedDatePeriods = [
        '2025-09', // September 2025
        '2025-10', // October 2025
        '2025-11', // November 2025
    ];

    public function handle()
    {
        $userId = $this->option('user');
        $dryRun = (bool)$this->option('dry-run');
        $chunkSize = (int)$this->option('chunk-size');

        // Check if table is already populated
        $existingCount = PointsByFilterEntry::count();
        if ($existingCount > 0) {
            $this->warn("⚠️  Table already contains {$existingCount} entries.");
            
            if ($userId) {
                $this->warn("⚠️  This operation will only affect entries for user ID: {$userId}.");
            }
            if (!$this->confirm('Do you want to delete existing data and re-populate?', false)) {
                $this->info('❌ Operation cancelled.');
                return 0;
            }
            
            if ($userId) {
                $this->info('🗑️  Deleting existing data of user ID: '.$userId);
                PointsByFilterEntry::where('user_id', $userId)->delete();
            } else {
                $this->info('🗑️  Deleting existing data of all users');
                PointsByFilterEntry::truncate();
            }
            $this->info('✅ Existing data deleted.');
        }

        if ($dryRun) {
            $this->info('🔍 DRY RUN MODE - No data will be written to the database');
        }

        $this->info('🚀 Starting to populate points_by_filter_entries table...');
        $this->info('📅 Allowed date periods: ' . implode(', ', $this->allowedDatePeriods));
        
        $startTime = microtime(true);
        $totalEntries = 0;

        // Get all users (including those without activity logs)
        $userQuery = User::query();
        if ($userId) {
            $userQuery->where('id', $userId);
        }

        $userCount = $userQuery->count();
        $this->info("📊 Processing {$userCount} users (including those without activity logs)");

        $progressBar = $this->output->createProgressBar($userCount);
        $progressBar->start();

        $userQuery->chunk($chunkSize, function ($users) use (&$totalEntries, $dryRun, $progressBar) {
            foreach ($users as $user) {
                $userEntries = $this->processUser($user, $dryRun);
                $totalEntries += $userEntries;
                $progressBar->advance();
            }
        });

        $progressBar->finish();
        
        $executionTime = round(microtime(true) - $startTime, 2);
        
        $this->newLine(2);
        if ($dryRun) {
            $this->info("✅ DRY RUN completed in {$executionTime} seconds");
            $this->info("📈 Would have created {$totalEntries} entries");
        } else {
            $this->info("✅ Population completed in {$executionTime} seconds");
            $this->info("📈 Created {$totalEntries} entries");
        }

        return 0;
    }

    private function processUser(User $user, bool $dryRun): int
    {
        $entriesCreated = 0;
        
        // Get all activity logs for this user
        $activityLogs = QuestActivityLog::where('user_id', $user->id)
            ->orderBy('created_at')
            ->get();

        // Get all unique time periods from the logs, or default to 'alltime' if no logs
        $timePeriods = $activityLogs->isEmpty() ? ['alltime'] : $this->getTimePeriods($activityLogs);
        
        // Get active reputation categories (1=citizen, 2=mason, 3=sentinel) //@todo 4=senator is not yet active
        $categories = ReputationScoreCategory::whereIn('id', [1, 2, 3])->get();
        
        // Activity IDs to process - null means all activities, specific ID means that activity only
        $activityIds = [null]; // Start with null (all activities)
        
        // Add Telegram Points activity if it exists
        $telegramActivity = QuestActivity::where('name', 'Telegram Points')->first();
        if ($telegramActivity) {
            $activityIds[] = $telegramActivity->id;
        }

        foreach ($timePeriods as $period) {
            // Process for each category + all categories (null)
            $categoryIds = $categories->pluck('id')->toArray();
            $categoryIds[] = null; // Add "all categories"
            
            foreach ($categoryIds as $categoryId) {
                foreach ($activityIds as $activityId) {
                    $points = $this->calculatePointsForFilter($user->id, $categoryId, $activityId, $period, $activityLogs);
                    $lastLoggedTotalPoints = $this->getLastLoggedTotalPoints($user->id, $activityLogs, $categoryId, $activityId, $period);
                    
                    if (!$dryRun) {
                        PointsByFilterEntry::updateOrCreate(
                            [
                                'user_id' => $user->id,
                                'category_id' => $categoryId,
                                'activity_id' => $activityId,
                                'date_period' => $period === 'alltime' ? null : $period,
                            ],
                            [
                                'points' => $points,
                                'last_logged_total_points' => $lastLoggedTotalPoints,
                            ]
                        );
                    }
                    
                    $entriesCreated++;
                }
            }
        }

        return $entriesCreated;
    }

    private function getTimePeriods($activityLogs): array
    {
        $periods = ['alltime'];
        
        // Get unique year-month combinations from activity logs
        $monthlyPeriods = $activityLogs
            ->groupBy(function ($log) {
                return Carbon::parse($log->created_at)->format('Y-m');
            })
            ->keys()
            ->toArray();
        
        // Filter to only include allowed date periods
        $allowedPeriods = array_intersect($monthlyPeriods, $this->allowedDatePeriods);
        
        return array_merge($periods, $allowedPeriods);
    }

    /**
     * Calculate the total points for a user, category, activity, and period from the provided activity logs.
     *
     * Filters the activity logs by the given category, activity, and time period, then sums the 'points' field
     * for the matching logs. Returns the total as an integer.
     *
     * @param int $userId
     * @param int|null $categoryId
     * @param int|null $activityId
     * @param string $period
     * @param \Illuminate\Support\Collection $allLogs
     * @return int
     */
    private function calculatePointsForFilter(int $userId, ?int $categoryId, ?int $activityId, string $period, $allLogs): int
    {
        // Filter logs based on criteria
        $filteredLogs = $allLogs->filter(function ($log) use ($categoryId, $activityId, $period) {
            // Filter by category
            if ($categoryId !== null && $log->reputation_score_category_id != $categoryId) {
                return false;
            }
            
            // Filter by activity ID
            if ($activityId !== null && $log->activity_id != $activityId) {
                return false;
            }
            // null activityId means all activities, so no filtering needed
            
            // Filter by time period
            if ($period !== 'alltime') {
                $logDate = Carbon::parse($log->created_at)->format('Y-m');
                if ($logDate !== $period) {
                    return false;
                }
            }
            
            return true;
        });

        // Calculate total points
        $totalPoints = $filteredLogs->sum('points');
        
        return (int)$totalPoints;
    }

    private function getLastLoggedTotalPoints(int $userId, $allLogs, ?int $categoryId, ?int $activityId, string $period): ?int
    {
        // total_points represents cumulative points for a specific user + activity combination
        // Only calculate for "alltime" period - not for specific date periods as the total_points is not updated for specific date periods.
        if ($period !== 'alltime') {
            return null;
        }
        
        // Filter logs by category if specified
        $filteredLogs = $categoryId !== null
            ? $allLogs->where('reputation_score_category_id', $categoryId)
            : $allLogs;

        // If specific activity is requested, get total_points for that activity only
        if ($activityId !== null) {
            $latestLogForActivity = $filteredLogs
                ->where('activity_id', $activityId)
                ->sortByDesc('created_at')
                ->first();
            
            return $latestLogForActivity ? (int)$latestLogForActivity->total_points : 0;
        }

        // For all activities (activityId is null), sum up total_points from all activities
        $activityIds = $filteredLogs->pluck('activity_id')->unique();
        $totalPoints = 0;
        
        // For each activity, get the latest total_points (cumulative sum for that activity)
        foreach ($activityIds as $actId) {
            $latestLogForActivity = $filteredLogs
                ->where('activity_id', $actId)
                ->sortByDesc('created_at')
                ->first();
            
            if ($latestLogForActivity) {
                $totalPoints += (int)$latestLogForActivity->total_points;
            }
        }
        
        return $totalPoints;
    }
}
