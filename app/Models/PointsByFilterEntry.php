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
        //@todo check if all date periods are allowed
        
        \Illuminate\Support\Facades\Log::info('PointsByFilterEntry: updating from log entries', [
            'user_id' => $userId,
            'date_period' => $datePeriod,
            'log_entries_count' => count($logEntries)
        ]);

        // We'll work with the new log entries passed to the function
        // and increment existing filter entries rather than recalculating everything

        // Get active reputation categories
        $categories = \App\Models\ReputationScoreCategory::whereIn('id', [1, 2, 3])->get();
        
        // Activity IDs to process - null means all activities, specific ID means that activity only
        $activityIds = [null]; // Start with null (all activities)
        
        // Add Telegram Points activity if it exists in Citizen category (ID: 1)
        $telegramActivity = \App\Models\QuestActivity::where('name', 'Telegram Points')
            ->where('reputation_score_category_id', 1)
            ->first();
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
                    // Calculate points from new log entries only
                    $newPoints = static::calculatePointsFromNewLogs($logEntries, $categoryId, $activityId, $period);
                    
                    if ($newPoints > 0) {
                        // Get existing entry or create new one
                        $existingEntry = static::where('user_id', $userId)
                            ->where('category_id', $categoryId)
                            ->where('activity_id', $activityId)
                            ->where('date_period', $period === 'alltime' ? null : $period)
                            ->first();
                        
                        if ($existingEntry) {
                            // Increment existing points
                            $existingEntry->increment('points', $newPoints);
                            
                            // Update total_points for alltime entries
                            if ($period === 'alltime') {
                                $existingEntry->update([
                                    'last_logged_total_points' => static::getUpdatedTotalPoints($userId, $categoryId, $activityId)
                                ]);
                            }
                        } else {
                            // Create new entry
                            static::create([
                                'user_id' => $userId,
                                'category_id' => $categoryId,
                                'activity_id' => $activityId,
                                'date_period' => $period === 'alltime' ? null : $period,
                                'points' => $newPoints,
                                'last_logged_total_points' => $period === 'alltime' ? static::getUpdatedTotalPoints($userId, $categoryId, $activityId) : null,
                            ]);
                        }
                    }
                }
            }
        }
    }

    /**
     * Calculate points from new log entries only (not all historical logs)
     */
    private static function calculatePointsFromNewLogs(array $logEntries, ?int $categoryId, ?int $activityId, string $period): int
    {
        $totalPoints = 0;
        
        foreach ($logEntries as $log) {
            // Filter by category
            if ($categoryId !== null && $log['reputation_score_category_id'] != $categoryId) {
                continue;
            }
            
            // Filter by activity ID
            if ($activityId !== null && $log['activity_id'] != $activityId) {
                continue;
            }
            
            // Filter by time period
            if ($period !== 'alltime') {
                $logDate = \Carbon\Carbon::parse($log['created_at'])->format('Y-m');
                if ($logDate !== $period) {
                    continue;
                }
            }
            
            $totalPoints += (int)$log['points'];
        }
        
        return $totalPoints;
    }

    
    /**
     * Get updated total points for a user, category, and activity combination
     * This method gets the latest total_points from quest_activity_logs
     * Handles "all categories" and "all activities" by summing their total_points
     */
    private static function getUpdatedTotalPoints(int $userId, ?int $categoryId, ?int $activityId): int
    {
        $query = \App\Models\QuestActivityLog::where('user_id', $userId)
            ->whereNull('revoked_at'); // DODAJ OVO
        
        // Filter by category if specified
        if ($categoryId !== null) {
            $query->where('reputation_score_category_id', $categoryId);
        }
        
        // If specific activity is requested, get total_points for that activity only
        if ($activityId !== null) {
            $maxTotalPoints = $query
                ->where('activity_id', $activityId)
                ->max('total_points');

            return $maxTotalPoints ? (int)$maxTotalPoints : 0;
        }

        // For all activities (activityId is null), we need to sum total_points from all activities
        // But we need to be careful: total_points is cumulative per activity, so we sum the latest
        // total_points from each unique activity
        $activityIds = $query->pluck('activity_id')->unique();
        $totalPoints = 0;
        
        // For each activity, get the latest total_points (cumulative sum for that activity)
        foreach ($activityIds as $actId) {
            // This logic is now consistent with the approach in PopulatePointsByFilterEntries
            $maxTotalPoints = \App\Models\QuestActivityLog::where('user_id', $userId)
                ->where('activity_id', $actId)
                ->whereNull('revoked_at') // Only count non-revoked logs
                ->when($categoryId !== null, function ($query) use ($categoryId) {
                    $query->where('reputation_score_category_id', $categoryId);
                })
                ->max('total_points');

            if ($maxTotalPoints) {
                $totalPoints += (int)$maxTotalPoints;
            }
        }
        
        return $totalPoints;
    }
}
