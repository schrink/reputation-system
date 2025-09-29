<?php

namespace App\Nova\Filters;

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class QuestCompletionUserFilter extends Filter
{
    public $component = 'select-filter';

    public function name()
    {
        return 'User (AFNS or ID)';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        return $query->where('user_id', $value);
    }

    public function options(NovaRequest $request)
    {
        $users = User::query()
            ->select('id', 'afns', 'name')
            ->orderByRaw('CASE WHEN afns IS NULL THEN 1 ELSE 0 END')
            ->orderBy('afns')
            ->limit(500)
            ->get();

        $options = [];
        foreach ($users as $user) {
            $labelParts = [];
            if (!empty($user->afns)) {
                $labelParts[] = $user->afns;
            }
            if (!empty($user->name)) {
                $labelParts[] = $user->name;
            }
            $label = trim(implode(' • ', $labelParts));
            if ($label === '') {
                $label = 'User';
            }
            $label .= ' (ID: ' . $user->id . ')';
            $options[$label] = (string) $user->id;
        }

        return $options;
    }
}


