<?php


namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\HasMany;

class QuestUserCompletion extends Resource
{
    public static $model = \App\Models\QuestUserCompletion::class;

    public static $title = 'id';

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),

            Text::make('Wallet Address')
                ->sortable()
                ->rules('required', 'max:255'),

            BelongsTo::make('Quest'),

            Boolean::make('Completed'),

            HasMany::make('Step Completions', 'stepCompletions', QuestStepCompletion::class),
        ];
    }
}
