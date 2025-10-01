<?php

namespace App\Nova\Filters;

use Illuminate\Http\Request;
use Laravel\Nova\Filters\BooleanFilter;

class HasPendingAppeal extends BooleanFilter
{
    public function apply(Request $request, $query, $value)
    {
        if ($value['pending_appeals']) {
            return $query->where('has_appeal', true)
                        ->whereRaw("JSON_EXTRACT(proofs, '$.appeal.status') = 'pending'");
        }

        return $query;
    }

    public function options(Request $request)
    {
        return [
            'Show Pending Appeals' => 'pending_appeals',
        ];
    }

    public function default()
    {
        return [
            'pending_appeals' => false,
        ];
    }
} 