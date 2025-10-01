<?php


namespace App\Nova;

use Laravel\Nova\Fields\DateTime;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Actions\Action;
class QuestUserCompletion extends Resource
{
    public static $model = \App\Models\QuestUserCompletion::class;

    public static $title = 'id';

    public static $search = [
        'id', 'user_id', 'quest_id'
    ];

    public static $searchRelations = [
        'user' => ['id', 'name', 'afns', 'wallet_address'],
        'quest' => ['id', 'name'],
    ];

      public static function label()
    {
        return "Quest Completions";
    }

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make('User'),

            BelongsTo::make('Quest'),

            Boolean::make('Completed'),

            DateTime::make('Completed At')->nullable(),

            Code::make('Scores')->json(),

            Boolean::make('Revoked', 'revoked_by_admin')
                ->readonly(),
                
            DateTime::make('Revoked At', 'revoked_at')
                ->readonly()
                ->hideFromIndex(),
                
            Text::make('Revoked Reason', 'revoked_reason')
                ->readonly()
                ->hideFromIndex(),

            HasMany::make('Step Completions', 'stepCompletions', QuestStepCompletion::class),
        ];
    }

    public function filters(NovaRequest $request)
    {
        return [
            new Filters\QuestCompletionUserFilter(),
            new Filters\QuestCompletionQuestFilter(),
            new Filters\QuestCompletionCompletedStatusFilter(),
            new Filters\QuestCompletionCompletedFromFilter(),
            new Filters\QuestCompletionCompletedToFilter(),
        ];
    }

    public function lenses(NovaRequest $request)
    {
        return [
            new Lenses\CompletionsByUser(),
            new Lenses\CompletionsByQuest(),
        ];
    }

    public function actions(Request $request)
    {
        return [
            new \App\Nova\Actions\RevokeQuestCompletion,
            new \App\Nova\Actions\ReactivateQuestCompletion,
        ];
    }
}
