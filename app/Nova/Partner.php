<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Resource;

class Partner extends Resource
{
    public static $model = \App\Models\Partner::class;

    public static $title = 'name';

    public static function label()
    {
        return "Partners";
    }

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),

            Text::make('Name')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make('Apex User ID', 'apex_user_id')
                ->readonly()
                ->help('Auto-generated UUID of the partner in MVP API'),

            Textarea::make('Description')
                ->alwaysShow()
                ->rules('nullable'),

            Select::make('Status')
                ->options([
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                ])
                ->default('active')
                ->displayUsingLabels()
                ->rules('required'),
        ];
    }
}
