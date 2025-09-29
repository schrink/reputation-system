<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class StepCompletionStatusFilter extends Filter
{
    public $component = 'select-filter';

    public function name()
    {
        return 'Step Status';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        if ($value === null || $value === '') {
            return $query;
        }
        return $query->where('status', $value);
    }

    public function options(NovaRequest $request)
    {
        return [
            'Not Started' => 'not_started',
            'Pending' => 'pending',
            'Completed' => 'completed',
            'Rejected' => 'rejected',
        ];
    }
}


