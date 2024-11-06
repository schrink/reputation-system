<?php

namespace App\Nova\Metrics;

use App\Models\QuestActivityLog;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class TotalMasonScore extends Value
{
    public function calculate(NovaRequest $request)
    {

        $userId = $this->meta['userId'] ?? null;

        return $this->result(
            QuestActivityLog::where('user_id', $userId)
                ->where('reputation_score_category_id', 2)
                ->sum('weighted_score')
        );
    }

    public function name()
    {
        return 'Mason';
    }
}
