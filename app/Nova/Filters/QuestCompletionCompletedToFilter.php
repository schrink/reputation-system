<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\DateFilter;
use Laravel\Nova\Http\Requests\NovaRequest;

class QuestCompletionCompletedToFilter extends DateFilter
{
    public function name()
    {
        return 'Completed To';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        return $query->whereDate('completed_at', '<=', $value);
    }
}


