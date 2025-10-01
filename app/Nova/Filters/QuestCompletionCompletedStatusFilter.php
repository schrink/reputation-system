<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class QuestCompletionCompletedStatusFilter extends Filter
{
    public $component = 'select-filter';

    public function name()
    {
        return 'Completion Status';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        if ($value === null || $value === '') {
            return $query;
        }
        if ($value === 'completed') {
            return $query->where('completed', true);
        }
        if ($value === 'not_completed') {
            return $query->where('completed', false);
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


