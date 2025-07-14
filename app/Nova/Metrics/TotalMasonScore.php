<?php

namespace App\Nova\Metrics;

use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class TotalMasonScore extends Value
{
     public function calculate(NovaRequest $request)
    {
        $userId = $request->resourceId ?? null;

        // Use the LocalReputationScoreService for consistent calculation
        $scoreService = app(\App\Services\LocalReputationScoreService::class);
        $categoryId = 2; // Mason category
        
        $score = $scoreService->calculateCategoryScore($userId, $categoryId);

        return $this->result($score);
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
        return 'Mason';
    }
}
