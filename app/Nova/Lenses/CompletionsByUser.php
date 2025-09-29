<?php

namespace App\Nova\Lenses;

use Illuminate\Support\Facades\DB;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Lenses\Lens;

class CompletionsByUser extends Lens
{
    public function name()
    {
        return 'Completions by User';
    }

    public static function query(NovaRequest $request, $query)
    {
        return $request->withOrdering($request->withFilters(
            $query->leftJoin('users', 'quest_user_completions.user_id', '=', 'users.id')
                ->select(
                    'quest_user_completions.user_id',
                    DB::raw('COUNT(*) as total_completions'),
                    DB::raw('users.afns as user_afns'),
                    DB::raw('users.name as user_name')
                )
                ->groupBy('quest_user_completions.user_id', 'users.afns', 'users.name')
        ));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Text::make('User AFNS', 'user_afns')->onlyOnIndex(),
            Text::make('User Name', 'user_name')->onlyOnIndex(),
            Text::make('User ID', 'user_id')->onlyOnIndex(),
            Number::make('Total Completions', 'total_completions')->onlyOnIndex(),
        ];
    }
}


