<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Image;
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

            Text::make('Website', 'website')
                ->nullable()
                ->help('Example: https://apexfusion.org')
                ->rules('nullable', 'url'),

            Image::make('Logo Image', 'logo_image')
                ->disk('public')
                ->path('partner_images') // Optional: specify a subdirectory within the disk
                ->prunable() // Optional: allows deleting the file if the model is deleted
                ->rules('required', 'image', 'max:2048')
                ->showOnDetail() // To display on the detail view
                ->showOnIndex(), // To display on the index view, // Validation rules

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
