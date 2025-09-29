<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class PointsByFilterEntry extends Model
{
    protected $table = 'points_by_filter_entries';

    protected $fillable = [
        'points',
        'last_logged_total_points', // IMPORTANT: This is cumulative points for a specific user + activity combination ✅
        'user_id',
        'category_id',  // 1=citizen, 2=mason, 3=sentinel, 4=senator, NULL=all categories
        'activity_id', // NULL if all activities, id if tied to an activity
        'date_period', // Fixed format, determined by filters in leaderboard page. So - 'alltime', '2025-09', '2025-10', '2025-11', '2025-12', etc.
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    public function category()
    {
        return $this->belongsTo(ReputationScoreCategory::class);
    }

    public function activity()
    {
        return $this->belongsTo(QuestActivity::class);
    }

    /**
     * Updates the points_by_filter_entries table with new log entries.
     * Called when a user completes a quest to keep the table in sync.
     */
    public static function updateFromLogEntries(array $logEntries): void
    {
        if (empty($logEntries)) {
            return;
        }

        $userId = $logEntries[0]['user_id'];
        $datePeriod = now()->format('Y-m'); // Current month for new entries
        
        \Illuminate\Support\Facades\Log::info('PointsByFilterEntry: updating from log entries', [
            'user_id' => $userId,
            'date_period' => $datePeriod,
            'log_entries_count' => count($logEntries)
        ]);

        // Get all activity logs for this user to calculate totals
        $allActivityLogs = \App\Models\QuestActivityLog::where('user_id', $userId)
            ->orderBy('created_at')
            ->get();

        // Get active reputation categories
        $categories = \App\Models\ReputationScoreCategory::whereIn('id', [1, 2, 3])->get();
        
        // Activity IDs to process - null means all activities, specific ID means that activity only
        $activityIds = [null]; // Start with null (all activities)
        
        // Add Telegram Points activity if it exists
        $telegramActivity = \App\Models\QuestActivity::where('name', 'Telegram Points')->first();
        if ($telegramActivity) {
            $activityIds[] = $telegramActivity->id;
        }

        // Process for each category + all categories (null)
        $categoryIds = $categories->pluck('id')->toArray();
        $categoryIds[] = null; // Add "all categories"
        
        // Process both current month and alltime entries
        $periods = [$datePeriod, 'alltime'];
        
        foreach ($periods as $period) {
            foreach ($categoryIds as $categoryId) {
                foreach ($activityIds as $activityId) {
                    // Calculate points for this filter combination
                    $points = static::calculatePointsForFilter($userId, $categoryId, $activityId, $period, $allActivityLogs);
                    $lastLoggedTotalPoints = static::getLastLoggedTotalPoints($userId, $allActivityLogs, $categoryId, $activityId, $period);
                    
                    static::updateOrCreate(
                        [
                            'user_id' => $userId,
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
            }
        }
    }

    /**
     * Calculate the total points for a user, category, activity, and period from the provided activity logs.
     */
    private static function calculatePointsForFilter(int $userId, ?int $categoryId, ?int $activityId, string $period, $allLogs): int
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
            
            // Filter by time period
            if ($period !== 'alltime') {
                $logDate = \Carbon\Carbon::parse($log->created_at)->format('Y-m');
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

    private static function getLastLoggedTotalPoints(int $userId, $allLogs, ?int $categoryId, ?int $activityId, string $period): ?int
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

    /**
     * Get/set the points attribute.
     * Divides by 100 when getting (database stores as integer cents)
     * Multiplies by 100 when setting (converts to integer cents for storage)
     */
    /* @todo remove this if we are not using it. Not sure why its necessary since points are stored regularly in db */
    /* protected function points(): Attribute
    {
        return Attribute::make(
            get: fn (int $value) => $value / 100,
            set: fn (int $value) => $value * 100,
        );
    } */
}
