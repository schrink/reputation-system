<?php

namespace App\Nova\Metrics;

use App\Models\QuestActivityLog;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class TotalSentinelScore extends Value
{
    public function calculate(NovaRequest $request)
    {
        $userId = $request->resourceId ?? null;

        return $this->result(
            QuestActivityLog::where('user_id', $userId)
                ->where('reputation_score_category_id', 3)
                ->sum('weighted_score')  ?? 1
        );
    }

    public function name()
    {
        return 'Sentinel';
    }
}
