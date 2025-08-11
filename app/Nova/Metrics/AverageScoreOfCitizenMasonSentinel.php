<?php

namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\ReputationScoreCategory;

class AverageScoreOfCitizenMasonSentinel extends Value
{
    public function calculate(NovaRequest $request)
    {
        $userId = $request->resourceId ?? null;

        // Use the LocalReputationScoreService for consistent calculation
        $scoreService = app(\App\Services\LocalReputationScoreService::class);
        
        // Get scores for all categories
        $scores = $scoreService->calculateUserScores($userId);

        // Average only active categories (first three)
        $activeCategoryIds = ReputationScoreCategory::whereIn('id', [1, 2, 3])->pluck('id')->toArray();
        $activeScores = array_values(array_intersect_key($scores, array_flip($activeCategoryIds)));
        $overallAverageScore = count($activeScores) > 0 ? array_sum($activeScores) / count($activeScores) : 0;

        return $this->result(number_format($overallAverageScore, 8));
    }

    public function ranges()
    {
        return [
            30 => '30 Days',
            60 => '60 Days',
            365 => '365 Days',
            'TODAY' => 'Today',
            'YESTERDAY' => 'Yesterday',
            'MTD' => 'Month To Date',
            'QTD' => 'Quarter To Date',
            'YTD' => 'Year To Date',
        ];
    }

    public function name()
    {
        return 'Total Score';
    }
}
