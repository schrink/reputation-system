<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\BooleanFilter;
use Laravel\Nova\Http\Requests\NovaRequest;

class QuestCompletionCompletedStatusFilter extends BooleanFilter
{
    public function name()
    {
        return 'Completion Status';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        if (isset($value['completed']) && $value['completed'] === true) {
            $query->where('completed', true);
        }
        if (isset($value['not_completed']) && $value['not_completed'] === true) {
            $query->orWhere('completed', false);
        }
        return $query;
    }

    public function options(NovaRequest $request)
    {
        return [
            'Completed' => 'completed',
            'Not Completed' => 'not_completed',
        ];
    }
}


