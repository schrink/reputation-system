<?php

namespace App\Services;

use App\Models\Quest;
use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use Illuminate\Support\Facades\Log;

class ReputationCalculator
{
    /**
     * Calculates the user’s new reputation logs and scores based on quest activities.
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

        foreach ($quest->questActivities as $activity) {
            // In the original code, pivot->weight was used as "points to add"
            $currentPoints = (int)($activity->pivot->weight ?? 0);

            // sum of previous points for this activity
            $previousPoints = QuestActivityLog::where('user_id', $userId)
                ->where('activity_id', $activity->id)
                ->sum('points');

            // total points for this activity so far
            $totalPoints = $previousPoints + $currentPoints;

            // The "fancy formula"
            $calculatedScore = 1 + (9 * pow($totalPoints, 4))
                                 / (pow($totalPoints, 4)
                                    + 10000 * pow($totalPoints, 3)
                                    + 100 * pow($totalPoints, 2));

            $weightedScore = round($calculatedScore * $activity->weight, 8);

            // Prepare a log entry row
            $logEntries[] = [
                'user_id'                    => $userId,
                'quest_id'                   => $quest->id,
                'reputation_score_category_id' => $activity->reputation_score_category_id,
                'activity_id'                => $activity->id,
                'weight'                     => $activity->weight,
                'points'                     => $currentPoints,
                'total_points'               => $totalPoints,
                'score'                      => round($calculatedScore, 8),
                'weighted_score'             => $weightedScore,
                'created_at'                 => now(),
                'updated_at'                 => now(),
            ];

            // Prepare data for $questUserCompletion->scores
            $activityScores[] = [
                'activity_id' => $activity->id,
                'points'      => $currentPoints,
            ];
        }

        return [
            'logEntries'     => $logEntries,
            'activityScores' => $activityScores,
        ];
    }
}
