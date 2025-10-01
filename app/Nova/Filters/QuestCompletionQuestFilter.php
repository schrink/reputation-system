<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class QuestCompletionQuestFilter extends Filter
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
            return $query->where('quest_id', (int) $trimmed);
        }

        return $query->whereHas('quest', function ($q) use ($trimmed) {
            $q->where('name', 'like', '%' . $trimmed . '%');
        });
    }
}


