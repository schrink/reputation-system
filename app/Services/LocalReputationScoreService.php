<?php

namespace App\Services;

use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use App\Models\ReputationScoreCategory;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class LocalReputationScoreService
{
    /**
     * Calculate reputation scores locally for a specific user
     *
     * @param int $userId
     * @return array [category_id => score]
     */
    public function calculateUserScores(int $userId): array
    {
        $scores = [];
        
        // Get only active reputation score categories (1, 2, 3)
        $categories = ReputationScoreCategory::whereIn('id', [1, 2, 3])->get();
        
        foreach ($categories as $category) {
            $scores[$category->id] = $this->calculateCategoryScore($userId, $category->id);
        }
        
        return $scores;
    }

    /**
     * Calculate score for a specific category for a user
     *
     * @param int $userId
     * @param int $categoryId
     * @return float
     */
    public function calculateCategoryScore(int $userId, int $categoryId): float
    {
        // Get all activities for this category
        $activities = QuestActivity::where('reputation_score_category_id', $categoryId)->get();
        
        if ($activities->isEmpty()) {
            return 1.0; // Default score
        }
        
        $totalWeightedPoints = 0;
        
        foreach ($activities as $activity) {
            // Get the latest non-revoked log for this activity to get total_points (cumulative sum)
            $latestLog = QuestActivityLog::where('user_id', $userId)
                ->where('activity_id', $activity->id)
                ->whereNull('revoked_at') // Only count non-revoked logs
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->first();
            
            // If no non-revoked logs exist for this activity, use 0 points
            $totalPoints = $latestLog ? $latestLog->total_points : 0;
            
            // Apply activity weight to the points (no category weight - all categories equal)
            $activityWeight = $activity->weight ?? 1;
            $weightedPoints = $totalPoints * $activityWeight;
            
            $totalWeightedPoints += $weightedPoints;
        }
        
        // Apply the new formula to convert total weighted points to score
        if ($totalWeightedPoints == 0) {
            return 1.0; // Base score when no points
        }
        
        // New formula designed for large numbers (thousands of points)
        // Scale down the points then apply the formula
        $scaledPoints = $totalWeightedPoints / 750; // Adjusted scale to 750 based on production data analysis
        
        $calculatedScore = 1 + (9 * pow($scaledPoints, 4)) / (
            pow($scaledPoints, 4) + 
            100 * pow($scaledPoints, 3) + 
            10 * pow($scaledPoints, 2)
        );
        
        // Ensure the score doesn't exceed 10
        $calculatedScore = min($calculatedScore, 10.0);
        
        return round($calculatedScore, 8);
    }

    /**
     * Get scores for all users from cache or calculate locally
     *
     * @return array [user_id => [category_id => score]]
     */
    public function getAllUserScores(): array
    {
        $cacheKey = 'local_reputation_scores_all_users';
        
        return Cache::remember($cacheKey, 3600, function () {
            // Log::info('Calculating all user scores locally - cache miss');
            
            $allScores = [];
            
            // Get all users that have activity logs
            $userIds = QuestActivityLog::distinct('user_id')->pluck('user_id');
            
            foreach ($userIds as $userId) {
                $allScores[$userId] = $this->calculateUserScores($userId);
            }
            
            return $allScores;
        });
    }

    /**
     * Get scores for a specific user with caching
     *
     * @param int $userId
     * @param bool $forceRefresh
     * @return array [category_id => score]
     */
    public function getUserScores(int $userId, bool $forceRefresh = false): array
    {
        $cacheKey = "local_reputation_scores_user_{$userId}";
        
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }
        
        return Cache::remember($cacheKey, 1800, function () use ($userId) {
            return $this->calculateUserScores($userId);
        });
    }

    /**
     * Clear all score caches
     */
    public function clearCache(): void
    {
        Cache::forget('local_reputation_scores_all_users');
        
        // Clear individual user caches - this is a simple approach
        // In production, you might want to use cache tags for better management
        $userIds = QuestActivityLog::distinct('user_id')->pluck('user_id');
        foreach ($userIds as $userId) {
            Cache::forget("local_reputation_scores_user_{$userId}");
        }
        
        // Log::info('Cleared all local reputation score caches');
    }

    /**
     * Check if user scores need to be refreshed based on recent activity
     *
     * @param int $userId
     * @return bool
     */
    public function shouldRefreshUserScores(int $userId): bool
    {
        $cacheKey = "local_reputation_scores_user_{$userId}";
        
        if (!Cache::has($cacheKey)) {
            return true; // No cache, needs refresh
        }
        
        // Check if there are new activity logs since cache was created
        $cacheTimestamp = Cache::get($cacheKey . '_timestamp', Carbon::now()->subHours(2));
        
        $hasNewActivity = QuestActivityLog::where('user_id', $userId)
            ->where('created_at', '>', $cacheTimestamp)
            ->exists();
            
        return $hasNewActivity;
    }

    /**
     * Get default scores for a user (when no activity logs exist)
     * Only returns active categories (1, 2, 3)
     *
     * @return array
     */
    public function getDefaultScores(): array
    {
        return [1 => 1.0, 2 => 1.0, 3 => 1.0]; // Citizen, Mason, Sentinel (active categories only)
    }

    /**
     * Invalidate cache for a specific user
     *
     * @param int $userId
     */
    public function invalidateUserCache(int $userId): void
    {
        $cacheKey = "local_reputation_scores_user_{$userId}";
        Cache::forget($cacheKey);
        Cache::forget($cacheKey . '_timestamp');
        
        // Also invalidate the all users cache since this user's scores changed
        Cache::forget('local_reputation_scores_all_users');
        
        // Log::info("Invalidated reputation score cache for user {$userId}");
    }

    /**
     * Recalculate scores for the user and persist the average (active categories) to users.total_score.
     * This keeps Profile and Leaderboard (which rely on DB value) in sync with Dashboard.
     */
    public function refreshAndPersistUserTotalScore(int $userId): void
    {
        try {
            // Force refresh user scores from local data
            $scores = $this->getUserScores($userId, true);

            // Consider only active categories (1, 2, 3)
            $activeCategoryIds = [1, 2, 3];
            $activeScores = array_intersect_key($scores, array_flip($activeCategoryIds));
            $totalScore = count($activeScores) > 0 ? array_sum($activeScores) / count($activeScores) : 0.0;

            // Persist to DB
            User::where('id', $userId)->update([
                'total_score' => $totalScore,
                'scores_cached_at' => now(),
            ]);

            // Log::info('Persisted recalculated total_score for user', [
            //     'user_id' => $userId,
            //     'total_score' => $totalScore,
            // ]);

            // Invalidate related per-user caches so frontend picks up fresh data
            Cache::forget("user_profile_data_{$userId}_heavy");
            Cache::forget("user_profile_data_{$userId}_light");
            Cache::forget("user_rank_{$userId}");
            Cache::forget("dashboard_data_user_{$userId}");
        } catch (\Throwable $e) {
            Log::error('Failed to refresh and persist user total_score', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
        }
    }
} 