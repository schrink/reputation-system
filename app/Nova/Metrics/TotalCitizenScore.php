<?php

namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\QuestActivityLog;

class TotalCitizenScore extends Value
{
    public function calculate(NovaRequest $request)
    {
        $userId = $request->resourceId ?? null;

        return $this->result(
            QuestActivityLog::where('user_id', $userId)
                ->where('reputation_score_category_id', 1)
                ->sum('weighted_score') ?? 1
        );
    }

    public function name()
    {
        return 'Citizen';
    }
}
