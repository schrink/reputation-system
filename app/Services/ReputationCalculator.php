<?php

namespace App\Services;

use App\Models\Quest;
use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ReputationCalculator
{
    /**
     * Calculates the user's new reputation logs and scores based on quest activities.
     *
     * @param  Quest  $quest  The quest the user just completed
     * @param  int    $userId
     * @return array  [ 'logEntries' => [...], 'activityScores' => [...] ]
     */
    public function calculate(Quest $quest, int $userId): array
    {
        // This will be inserted into quest_activity_logs
        $logEntries = [];

        // This will be stored in $userCompletion->scores (JSON)
        $activityScores = [];

        // Use transaction to ensure all logs are created or none
        DB::transaction(function () use ($quest, $userId, &$logEntries, &$activityScores) {
            foreach ($quest->questActivities as $activity) {
                // In the original code, pivot->weight was used as "points to add"
                $currentPoints = (int)($activity->pivot->weight ?? 0);

                // Delegate calculation and logging to the new method
                $logData = $this->logActivityPoints(
                    userId: $userId,
                    activityId: $activity->id,
                    pointsAwarded: $currentPoints,
                    questId: $quest->id,
                    source: 'quest'
                );

                $logEntries[] = $logData;

                // Prepare data for $questUserCompletion->scores
                $activityScores[] = [
                    'activity_id' => $activity->id,
                    'points'      => $currentPoints,
                ];
            }
        });

        return [
            'logEntries'     => $logEntries,
            'activityScores' => $activityScores,
        ];
    }

    /**
     * Calculates scores and creates a log entry for a specific activity and points awarded.
     *
     * @param int $userId
     * @param int $activityId
     * @param int $pointsAwarded
     * @param int|null $questId
     * @param string $source
     * @return array The created log entry instance.
     * @throws \Exception If QuestActivity is not found.
     */
    public function logActivityPoints(int $userId, int $activityId, int $pointsAwarded, ?int $questId = null, string $source = 'quest'): array
    {
        $activity = QuestActivity::find($activityId);
        if (!$activity) {
            Log::error("ReputationCalculator: QuestActivity not found for ID: {$activityId}");
            throw new \Exception("QuestActivity not found for ID: {$activityId}");
        }

        // Guard: Check if points have already been logged for this specific quest and user to prevent duplicate claims
        if ($questId) {
            $existingLog = QuestActivityLog::where('user_id', $userId)
                ->where('quest_id', $questId)
                ->where('activity_id', $activityId)
                ->where('source', $source)
                ->whereNull('revoked_at')
                ->first();
                
            if ($existingLog) {
                Log::info('ReputationCalculator: Points already logged for this quest and activity, preventing duplicate claim', [
                    'user_id' => $userId,
                    'quest_id' => $questId,
                    'activity_id' => $activityId,
                    'source' => $source,
                    'existing_log_id' => $existingLog->id
                ]);
                
                // Return the existing log data instead of creating new one
                return [
                    'user_id'                    => $userId,
                    'quest_id'                   => $questId,
                    'reputation_score_category_id' => $activity->reputation_score_category_id,
                    'activity_id'                => $activityId,
                    'weight'                     => $activity->weight ?? 1,
                    'points'                     => 0, // No new points awarded
                    'total_points'               => $existingLog->total_points,
                    'score'                      => $existingLog->score,
                    'weighted_score'             => $existingLog->weighted_score,
                    'source'                     => $source,
                    'created_at'                 => now()->toDateTimeString(),
                    'updated_at'                 => now()->toDateTimeString(),
                ];
            }
        }

        // Sum previous non-revoked points for this specific activity and user
        $previousPoints = QuestActivityLog::where('user_id', $userId)
            ->where('activity_id', $activityId)
            ->whereNull('revoked_at') // Only count non-revoked logs
            ->sum('points');

        $totalPoints = $previousPoints + $pointsAwarded;

        // Apply the formula
        $calculatedScore = 1 + (9 * pow($totalPoints, 4))
                             / (pow($totalPoints, 4)
                                + 10000 * pow($totalPoints, 3)
                                + 100 * pow($totalPoints, 2));

        // Use the activity's own weight for weighted score calculation
        $activityWeight = $activity->weight ?? 1;
        $weightedScore = round($calculatedScore * $activityWeight, 8);

        // Prepare the data array for bulk insert
        $logData = [
            'user_id'                    => $userId,
            'quest_id'                   => $questId,
            'reputation_score_category_id' => $activity->reputation_score_category_id,
            'activity_id'                => $activityId,
            'weight'                     => $activityWeight,
            'points'                     => $pointsAwarded,
            'total_points'               => $totalPoints,
            'score'                      => round($calculatedScore, 8),
            'weighted_score'             => $weightedScore,
            'source'                     => $source,
            'created_at'                 => now()->toDateTimeString(), // Format for MySQL
            'updated_at'                 => now()->toDateTimeString(), // Format for MySQL
        ];

        Log::info("ReputationCalculator: Prepared activity log data.", [
             'user_id' => $userId,
             'activity_id' => $activityId,
             'points' => $pointsAwarded,
             'source' => $source,
             // 'log_id' => $logEntry->id // Removed as we don't create the entry here
        ]);

        return $logData; // Return the array
    }
}
