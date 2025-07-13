<?php

namespace App\Nova\Metrics;

use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class AverageScoreOfCitizenMasonSentinel extends Value
{
    public function calculate(NovaRequest $request)
    {
        $userId = $request->resourceId ?? null;

        // Use the LocalReputationScoreService for consistent calculation
        $scoreService = app(\App\Services\LocalReputationScoreService::class);
        
        // Get scores for all three categories
        $scores = $scoreService->calculateUserScores($userId);
        
        // Calculate overall average score
        $overallAverageScore = count($scores) > 0 ? array_sum($scores) / count($scores) : 0;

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
