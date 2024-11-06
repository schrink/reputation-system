<?php

namespace App\Nova\Metrics;

use App\Models\QuestActivityLog;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class AverageScoreOfCitizenMasonSentinel extends Value
{
    public function calculate(NovaRequest $request)
    {
        $userId = $this->meta['userId'] ?? null;

        // Get the total weighted scores for Citizen, Mason, and Sentinel categories
        $totalScore = QuestActivityLog::where('user_id', $userId)
            ->whereIn('reputation_score_category_id', [1, 2, 3]) // Citizen, Mason, Sentinel categories
            ->sum('weighted_score');

        // Get the count of these categories for averaging
        $categoryCount = QuestActivityLog::where('user_id', $userId)
            ->whereIn('reputation_score_category_id', [1, 2, 3])
            ->distinct('reputation_score_category_id')
            ->count();

        // Calculate the average by dividing the total score by the count of categories
        $averageScore = $categoryCount > 0 ? $totalScore / $categoryCount : 0;

        return $this->result(number_format($averageScore, 8));
    }

    public function name()
    {
        return 'Total Score';
    }
}
