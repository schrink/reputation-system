<?php

namespace App\Nova;

use Ebess\AdvancedNovaMediaLibrary\Fields\Media;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Color;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Resource;
use Whitecube\NovaFlexibleContent\Flexible;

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

            Textarea::make('Description')->alwaysShow(),

            Flexible::make('Metadata')
                ->addLayout('Roles', 'roles', [
                    Text::make('Role Name'),
//                    Text::make('Role Description'),
                ])
                ->button('Add Role'),

            Number::make('Weight')
                ->sortable()
                ->rules('required', 'numeric'),
            Color::make('Color')->required(),

            Media::make('Avatar')->rules('nullable'),
        ];
    }
}
