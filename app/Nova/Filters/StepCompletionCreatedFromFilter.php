<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class StepCompletionCreatedFromFilter extends Filter
{
    public $component = 'date-filter';
    public function name()
    {
        return 'Created From';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        if (empty($value)) {
            return $query;
        }
        return $query->whereDate('created_at', '>=', $value);
    }
}


