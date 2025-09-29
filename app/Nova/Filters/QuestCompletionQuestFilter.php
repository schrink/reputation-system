<?php

namespace App\Nova\Filters;

use App\Models\Quest;
use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class QuestCompletionQuestFilter extends Filter
{
    public $component = 'select-filter';

    public function name()
    {
        return 'Quest (Name or ID)';
    }

    public function apply(NovaRequest $request, $query, $value)
    {
        return $query->where('quest_id', $value);
    }

    public function options(NovaRequest $request)
    {
        $quests = Quest::query()
            ->select('id', 'name')
            ->orderBy('name')
            ->limit(500)
            ->get();

        $options = [];
        foreach ($quests as $quest) {
            $label = ($quest->name ?? 'Quest') . ' (ID: ' . $quest->id . ')';
            $options[$label] = (string) $quest->id;
        }

        return $options;
    }
}


