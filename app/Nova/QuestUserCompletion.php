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

class QuestUserCompletion extends Resource
{
    public static $model = \App\Models\QuestUserCompletion::class;

    public static $title = 'id';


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

            HasMany::make('Step Completions', 'stepCompletions', QuestStepCompletion::class),
        ];
    }
}
