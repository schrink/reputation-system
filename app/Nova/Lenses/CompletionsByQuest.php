<?php

namespace App\Nova\Lenses;

use Illuminate\Support\Facades\DB;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Lenses\Lens;

class CompletionsByQuest extends Lens
{
    public function name()
    {
        return 'Completions by Quest';
    }

    public static function query(NovaRequest $request, $query)
    {
        return $request->withOrdering($request->withFilters(
            $query->leftJoin('quests', 'quest_user_completions.quest_id', '=', 'quests.id')
                ->select(
                    'quest_user_completions.quest_id',
                    DB::raw('COUNT(*) as total_completions'),
                    DB::raw('quests.name as quest_name')
                )
                ->groupBy('quest_user_completions.quest_id', 'quests.name')
        ));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Text::make('Quest', 'quest_name')->onlyOnIndex(),
            Text::make('Quest ID', 'quest_id')->onlyOnIndex(),
            Number::make('Total Completions', 'total_completions')->onlyOnIndex(),
        ];
    }
}


