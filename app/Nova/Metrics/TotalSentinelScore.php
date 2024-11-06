<?php

namespace App\Nova\Metrics;

use App\Models\QuestActivityLog;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class TotalSentinelScore extends Value
{
    public function calculate(NovaRequest $request)
    {
        return $this->sum($request, QuestActivityLog::where('reputation_score_category_id', 3), 'weighted_score');
    }

    public function name()
    {
        return 'Sentinel';
    }
}
