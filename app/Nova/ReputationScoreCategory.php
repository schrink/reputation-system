<?php
namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Resource;

class ReputationScoreCategory extends Resource
{
    public static $model = \App\Models\ReputationScoreCategory::class;

    public static $title = 'name';

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),
            Text::make('Name')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make('Identifier')
                ->sortable()
                ->rules('required', 'max:255'),

            Number::make('Weight')
                ->sortable()
                ->rules('required', 'numeric'),
        ];
    }
}
