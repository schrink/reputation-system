<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\DateFilter;
use Laravel\Nova\Http\Requests\NovaRequest;

class QuestCompletionCompletedFromFilter extends DateFilter
{
    public function name()
    {
        return 'Completed From';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        return $query->whereDate('completed_at', '>=', $value);
    }
}


