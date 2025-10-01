<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class QuestCompletionUserFilter extends Filter
{
    public $component = 'text-filter';

    public function name()
    {
        return 'User (AFNS or ID)';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return $query;
        }

        // If numeric, allow direct ID match
        if (ctype_digit($trimmed)) {
            return $query->where('user_id', (int) $trimmed);
        }

        // Otherwise search by AFNS or user name
        return $query->whereHas('user', function ($q) use ($trimmed) {
            $q->where('afns', 'like', '%' . $trimmed . '%')
              ->orWhere('name', 'like', '%' . $trimmed . '%');
        });
    }
}


