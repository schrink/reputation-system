<?php

namespace App\Console\Commands;

use App\Models\PointsByFilterEntry;
use App\Models\QuestActivityLog;
use App\Models\ReputationScoreCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// @todo still to test this. Not ready for deployment.
// @todo make method/ command which will update this as necessary.
// @todo QuestStateMachine - update score -> make a new method which will update the points_by_filter_entries table.
// @todo check if you need this chukcing. Should be good since we have might to process a lot of data.
class PopulatePointsByFilterEntries extends Command
{
    protected $signature = 'points:populate-filter-entries {--user=} {--dry-run} {--chunk-size=100}';
    protected $description = 'Populate the points_by_filter_entries table with initial data from quest activity logs';

    public function handle()
    {
        $userId = $this->option('user');
        $dryRun = (bool)$this->option('dry-run');
        $chunkSize = (int)$this->option('chunk-size');

        if ($dryRun) {
            $this->info('🔍 DRY RUN MODE - No data will be written to the database');
        }

        $this->info('🚀 Starting to populate points_by_filter_entries table...');
        
        $startTime = microtime(true);
        $totalEntries = 0;

        // Get users with activity logs
        $userQuery = User::whereHas('questActivityLogs');
        if ($userId) {
            $userQuery->where('id', $userId);
        }

        $userCount = $userQuery->count();
        $this->info("📊 Processing {$userCount} users with quest activity logs");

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

        if ($activityLogs->isEmpty()) {
            return 0;
        }

        // Get all unique time periods from the logs
        $timePeriods = $this->getTimePeriods($activityLogs);
        
        // Get active reputation categories (1=citizen, 2=mason, 3=sentinel) //@todo 4=senator is not yet active
        $categories = ReputationScoreCategory::whereIn('id', [1, 2, 3])->get();
        
        // Activity types to process
        $activityTypes = ['all', 'telegram_points'];

        foreach ($timePeriods as $period) {
            // Process for each category + all categories (null)
            $categoryIds = $categories->pluck('id')->toArray();
            $categoryIds[] = null; // Add "all categories"
            
            foreach ($categoryIds as $categoryId) {
                foreach ($activityTypes as $activityType) {
                    $points = $this->calculatePointsForFilter($user->id, $categoryId, $activityType, $period, $activityLogs);
                    $lastLoggedTotalPoints = $this->getLastLoggedTotalPoints($user->id, $activityLogs);
                    
                    if (!$dryRun) {
                        PointsByFilterEntry::updateOrCreate(
                            [
                                'user_id' => $user->id,
                                'category_id' => $categoryId,
                                'activity_type' => $activityType,
                                'date_period' => $period,
                            ],
                            [
                                'points' => $points, // Will be multiplied by 100 due to accessor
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
        
        return array_merge($periods, $monthlyPeriods);
    }

    private function calculatePointsForFilter(int $userId, ?int $categoryId, string $activityType, string $period, $allLogs): int
    {
        // Filter logs based on criteria
        $filteredLogs = $allLogs->filter(function ($log) use ($categoryId, $activityType, $period) {
            // Filter by category
            if ($categoryId !== null && $log->reputation_score_category_id != $categoryId) {
                return false;
            }
            
            // Filter by activity type
            if ($activityType === 'telegram_points') {
                // You might need to adjust this based on how telegram activities are identified
                // For now, assuming we need to check activity identifier or some other field
                $activity = $log->activity;
                if (!$activity || !str_contains(strtolower($activity->identifier ?? ''), 'telegram')) {
                    return false;
                }
            }
            // 'all' activity type includes everything, so no filtering needed
            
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

    private function getLastLoggedTotalPoints(int $userId, $allLogs): int
    {
        // Get the most recent total_points from all activity logs for this user
        // This should match the "points" value when category_id is NULL, activity_type is 'all', and period is 'alltime'
        $latestLog = $allLogs->sortByDesc('created_at')->first();
        
        if (!$latestLog) {
            return 0; // @todo potentially simply set to NULL ? check db schema
        }

        // Sum all points from all activities for this user (equivalent to total_points from the latest log of each activity)
        $totalPoints = 0;
        $activitiesSeen = [];
        
        // Group by activity and get the latest total_points for each
        // @todo actually just fetch the total_points from the latest log of each activity
        foreach ($allLogs->sortByDesc('created_at') as $log) {
            if (!in_array($log->activity_id, $activitiesSeen)) {
                $totalPoints += (int)$log->total_points;
                $activitiesSeen[] = $log->activity_id;
            }
        }
        
        return $totalPoints;
    }
}
