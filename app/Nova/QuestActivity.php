<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Resource;

class QuestActivity extends Resource
{
    public static $model = \App\Models\QuestActivity::class;


    public static $title = 'name';

    public static function label()
    {
        return 'Activities';
    }


    public static function singularLabel()
    {
        return 'Activity';
    }

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),
            Text::make('Name')
                ->sortable()
                ->rules('required', 'max:255'),


            Number::make('Weight')->default(1.00)
                ->sortable()
                ->rules('required', 'numeric', 'min:0', 'max:1'),
            Text::make('Identifier')
                ->readonly()
                ->sortable(),

            BelongsTo::make('Reputation Score Category', 'reputationScoreCategory', 'App\Nova\ReputationScoreCategory')
                ->sortable()
                ->rules('required'),

        ];
    }
}
