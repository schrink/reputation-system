<?php

namespace App\Nova\Metrics;

use App\Models\QuestActivityLog;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class AverageScoreOfCitizenMasonSentinel extends Value
{
    public function calculate(NovaRequest $request)
    {
        $averageScore = QuestActivityLog::whereIn('reputation_score_category_id', [1, 2, 3])
            ->avg('weighted_score');

        return $this->result(round($averageScore, 8));
    }

    public function name()
    {
        return 'Average Score of Citizen, Mason, and Sentinel';
    }
}
