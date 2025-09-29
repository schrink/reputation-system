<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class StepCompletionLockFilter extends Filter
{
    public $component = 'select-filter';

    public function name()
    {
        return 'Lock Status';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        $cutoff = now()->subHours(24);

        if ($value === 'locked') {
            return $query->whereNotNull('locked_at')
                ->where('locked_at', '>', $cutoff);
        }

        if ($value === 'unlocked') {
            return $query->where(function ($q) use ($cutoff) {
                $q->whereNull('locked_at')
                  ->orWhere('locked_at', '<=', $cutoff);
            });
        }

        return $query;
    }

    public function options(NovaRequest $request)
    {
        return [
            'Locked (active)' => 'locked',
            'Unlocked / Lock expired' => 'unlocked',
        ];
    }
}


