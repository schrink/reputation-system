<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class StepCompletionQuestFilter extends Filter
{
    public $component = 'text-filter';

    public function name()
    {
        return 'Quest (Name or ID)';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return $query;
        }

        if (ctype_digit($trimmed)) {
            // Filter step completions by parent quest id via questStep -> quest
            return $query->whereHas('questStep.quest', function ($q) use ($trimmed) {
                $q->where('id', (int) $trimmed);
            });
        }

        return $query->whereHas('questStep.quest', function ($q) use ($trimmed) {
            $q->where('name', 'like', '%' . $trimmed . '%');
        });
    }
}


