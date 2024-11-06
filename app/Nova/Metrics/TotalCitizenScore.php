<?php

namespace App\Nova\Metrics;

use App\Models\QuestActivityLog;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class TotalCitizenScore extends Value
{
    public function calculate(NovaRequest $request)
    {
        return $this->sum($request, QuestActivityLog::where('reputation_score_category_id', 1), 'weighted_score');
    }

    public function name()
    {
        return 'Citizen';
    }
}
