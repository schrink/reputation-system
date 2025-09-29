<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\DateFilter;
use Laravel\Nova\Http\Requests\NovaRequest;

class StepCompletionCreatedToFilter extends DateFilter
{
    public function name()
    {
        return 'Created To';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        return $query->whereDate('created_at', '<=', $value);
    }
}


