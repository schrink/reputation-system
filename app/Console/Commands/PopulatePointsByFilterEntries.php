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

class PopulatePointsByFilterEntries extends Command
{
    protected $signature = 'reputation:populate-filter-entries {--user=} {--dry-run} {--chunk-size=100}';
    protected $description = 'Populate the points_by_filter_entries table with initial data from quest activity logs';
    
    /**
     * Minimum date period for filtering (configurable)
     * Only periods from this date onwards will be processed for date-specific entries.
     * Relevant as timeframe filter on leaderboard page in which points were gained (get points gained in september2025, for example)
     */
    private string $minimumDatePeriod = '2025-09';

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
        $this->info('📅 Processing date periods from: ' . $this->minimumDatePeriod . ' onwards');
        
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
        
        // Get all non-revoked activity logs for this user
        $activityLogs = QuestActivityLog::where('user_id', $user->id)
            ->whereNull('revoked_at') // Only count non-revoked logs
            ->orderBy('created_at')
            ->get();

        // DEBUG: Check for universe logs
        $universeLogs = $activityLogs->where('source', 'universe');
        if ($universeLogs->count() > 0) {
            $this->info("🔍 User {$user->id} has {$universeLogs->count()} universe logs");
            foreach ($universeLogs as $log) {
                $this->info("  - Universe log: activity_id={$log->activity_id}, points={$log->points}, created_at={$log->created_at}");
            }
        }

        // Get all unique time periods from the logs, or default to 'alltime' if no logs
        $timePeriods = $activityLogs->isEmpty() ? ['alltime'] : $this->getTimePeriods($activityLogs);
        
        // Get active reputation categories (1=citizen, 2=mason, 3=sentinel) //@todo 4=senator is not yet active
        $categories = ReputationScoreCategory::whereIn('id', [1, 2, 3])->get();
        
        // Activity IDs to process - null means all activities, specific ID means that activity only
        $activityIds = [null]; // Start with null (all activities)
        
        // Add Telegram Points activity if it exists in Citizen category (ID: 1)
        $telegramActivity = QuestActivity::where('name', 'Telegram Points')
            ->where('reputation_score_category_id', 1)
            ->first();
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
        
        // Filter to only include periods from minimum date onwards
        $allowedPeriods = array_filter($monthlyPeriods, function ($period) {
            return $period >= $this->minimumDatePeriod;
        });
        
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
        // HOTFIX: For ALL-TIME category aggregate (activity_id = NULL), compute exactly like Profile:
        // base quest points (source NULL or 'quest') + streak ('streak_milestone') + universe ('universe')
        if ($period === 'alltime' && $activityId === null && $categoryId !== null) {
            $base = (int)$allLogs->filter(function ($log) use ($categoryId) {
                if ($log->revoked_at !== null) return false;
                if ($log->reputation_score_category_id != $categoryId) return false;
                return is_null($log->source) || $log->source === 'quest';
            })->sum('points');

            $streak = (int)$allLogs->filter(function ($log) use ($categoryId) {
                if ($log->revoked_at !== null) return false;
                return $log->reputation_score_category_id == $categoryId && $log->source === 'streak_milestone';
            })->sum('points');

            $universe = (int)$allLogs->filter(function ($log) use ($categoryId) {
                if ($log->revoked_at !== null) return false;
                return $log->reputation_score_category_id == $categoryId && $log->source === 'universe';
            })->sum('points');

            return $base + $streak + $universe;
        }
        // DEBUG: Check if we have universe logs in the input
        $universeLogs = $allLogs->where('source', 'universe');
        if ($universeLogs->count() > 0) {
            $this->info("🔍 calculatePointsForFilter: Found {$universeLogs->count()} universe logs for user {$userId}, category {$categoryId}, activity {$activityId}, period {$period}");
        }

        // Compute minimum date cutoff for both 'alltime' and monthly aggregations
        $minDate = \Carbon\Carbon::createFromFormat('Y-m', $this->minimumDatePeriod)->startOfMonth();

        // Filter logs based on criteria
        $filteredLogs = $allLogs->filter(function ($log) use ($categoryId, $activityId, $period, $minDate) {
            // DODAJ OVO - skip revoked logs
            if ($log->revoked_at !== null) {
                return false;
            }
            
            // DODAJ OVO - skip special sources that will be added separately
            if (in_array($log->source, ['streak_milestone', 'universe'])) {
                return false;
            }
            
            // Filter by category
            if ($categoryId !== null && $log->reputation_score_category_id != $categoryId) {
                return false;
            }
            
            // Filter by activity ID
            if ($activityId !== null && $log->activity_id != $activityId) {
                return false;
            }
            // null activityId means all activities, so no filtering needed
            
            // ALWAYS apply cutoff (even for 'alltime')
            if (\Carbon\Carbon::parse($log->created_at)->lt($minDate)) {
                return false;
            }

            // Filter by time period
            if ($period !== 'alltime') {
                $logDate = \Carbon\Carbon::parse($log->created_at)->format('Y-m');
                if ($logDate !== $period) {
                    return false;
                }
            }
            
            return true;
        });

        // DEBUG: Check if universe logs made it through the filter
        $filteredUniverseLogs = $filteredLogs->where('source', 'universe');
        if ($filteredUniverseLogs->count() > 0) {
            $this->info("🔍 After filtering: {$filteredUniverseLogs->count()} universe logs remain");
        }

        // @audit-issue DEBUG: Show total points in universe logs after filtering
        $universePoints = $filteredUniverseLogs->sum('points');
        if ($universePoints > 0) {
            $this->info("🔢 Total points in universe logs after filtering: {$universePoints}");
            $this->info("🔢 Total points in all logs after filtering: {$filteredLogs->sum('points')}");
        }

        // Calculate total points based on period and activity granularity
        // ALLTIME:
        // - if $activityId === null: sum max(total_points) per activity (excluding special sources)
        // - if $activityId !== null: take max(total_points) for that activity
        // MONTHLY:
        // - sum raw 'points' (for that month)
        if ($period === 'alltime') {
            if ($activityId === null) {
                $activityIds = $filteredLogs->pluck('activity_id')->unique();
                $totalPoints = 0;
                foreach ($activityIds as $actId) {
                    $maxTotal = $filteredLogs->where('activity_id', $actId)->max('total_points');
                    if ($maxTotal) {
                        $totalPoints += (int) $maxTotal;
                    }
                }
            } else {
                $totalPoints = (int) ($filteredLogs->max('total_points') ?: 0);
            }
        } else {
            $totalPoints = (int) $filteredLogs->sum('points');
        }

        // Include special points only for MONTHLY category aggregates (ALL-TIME handled by HOTFIX above)
        if ($period !== 'alltime' && $activityId === null) {
            $totalPoints += $this->calculateSpecialPoints($userId, $categoryId, $period, $allLogs);
        }
        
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
            $maxTotalPoints = $filteredLogs
                ->where('activity_id', $activityId)
                ->max('total_points');

            return $maxTotalPoints ? (int)$maxTotalPoints : 0;
        }

        // For all activities (activityId is null), sum up total_points from all activities
        $activityIds = $filteredLogs->pluck('activity_id')->unique();
        $totalPoints = 0;
        
        // For each activity, get the highest total_points (cumulative sum for that activity)
        foreach ($activityIds as $actId) {
            $maxTotalPoints = $filteredLogs
                ->where('activity_id', $actId)
                ->max('total_points');
            
            if ($maxTotalPoints) {
                $totalPoints += (int)$maxTotalPoints;
            }
        }
        
        
        return $totalPoints;
    }

    /**
     * Calculate special points (Universe and Daily Streak) for category totals
     */
    private function calculateSpecialPoints(int $userId, ?int $categoryId, string $period, $allLogs): int
    {
        $specialPoints = 0;
        $minDate = \Carbon\Carbon::createFromFormat('Y-m', $this->minimumDatePeriod)->startOfMonth();
        
        // For specific categories, add Universe and Daily Streak points
        // These should be added to ALL categories since ProfileController adds them to all
        if ($categoryId !== null) {
            
            // 1. Add Universe points (source = 'universe')

            $universePoints = $allLogs->filter(function ($log) use ($period, $categoryId, $minDate) {
                if ($log->revoked_at !== null) return false;
                if ($log->source !== 'universe') return false;
                
                // IMPORTANT: Only include universe points if they belong to this category
                if ($log->reputation_score_category_id != $categoryId) return false;

                // ALWAYS apply cutoff (even for 'alltime')
                if (\Carbon\Carbon::parse($log->created_at)->lt($minDate)) return false;

                if ($period !== 'alltime') {
                    $logDate = \Carbon\Carbon::parse($log->created_at)->format('Y-m');
                    if ($logDate !== $period) return false;
                }
                
                return true;
            })->sum('points');
            
            $specialPoints += $universePoints;
            
            // 2. Add Daily Streak points (source = 'streak_milestone')  

            $streakPoints = $allLogs->filter(function ($log) use ($period, $categoryId, $minDate) {
                if ($log->revoked_at !== null) return false;
                if ($log->source !== 'streak_milestone') return false;
                
                // IMPORTANT: Only include streak points if they belong to this category
                if ($log->reputation_score_category_id != $categoryId) return false;
                
                // ALWAYS apply cutoff (even for 'alltime')
                if (\Carbon\Carbon::parse($log->created_at)->lt($minDate)) return false;


                if ($period !== 'alltime') {
                    $logDate = \Carbon\Carbon::parse($log->created_at)->format('Y-m');
                    if ($logDate !== $period) return false;
                }
                
                return true;
            })->sum('points');
            
            $specialPoints += $streakPoints;
            
            if ($specialPoints > 0) {
                $this->info("🎯 Added {$specialPoints} special points to category {$categoryId} (Universe: {$universePoints}, Streak: {$streakPoints})");
            }
        }
        
        return $specialPoints;
    }
}
