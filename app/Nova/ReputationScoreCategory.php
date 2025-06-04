<?php

namespace App\Nova;

use Ebess\AdvancedNovaMediaLibrary\Fields\Media;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Color;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\UUID;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Resource;
use Whitecube\NovaFlexibleContent\Flexible;

class ReputationScoreCategory extends Resource
{
    public static $model = \App\Models\ReputationScoreCategory::class;

    public static $title = 'name';
    public static function label()
    {
        return "Categories";
    }
    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),
            Text::make('Name')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make('Identifier')
                ->sortable()
                ->readonly()
                ->help('This will be automatically assigned after syncing with MVP API'),

            Textarea::make('Description')->alwaysShow(),

            Flexible::make('Metadata')
                ->addLayout('Roles', 'roles', [
                    Text::make('Role Name'),
                ])
                ->button('Add Role'),

            Number::make('Weight')
                ->sortable()
                ->rules('required', 'numeric'),
            Color::make('Color')->required(),

            // Partner fields
            BelongsTo::make('Partner')
                ->nullable()
                ->help('Partner associated with this category. When selected, a UUID will be automatically generated for the category.'),

            Text::make('Apex User ID', 'apex_user_id')
                ->onlyOnDetail()
                ->help('UUID of the Partner in MVP API. This is automatically generated when a Partner is selected.'),

            // Add avatar media fields for each score range
            Media::make('Avatar (1-2)', 'avatar_1_2')->rules('nullable'),
            Media::make('Avatar (3-4)', 'avatar_3_4')->rules('nullable'),
            Media::make('Avatar (5-6)', 'avatar_5_6')->rules('nullable'),
            Media::make('Avatar (7-8)', 'avatar_7_8')->rules('nullable'),
            Media::make('Avatar (9-10)', 'avatar_9_10')->rules('nullable'),

            // Default Avatar field as a fallback
            Media::make('Default Avatar', 'avatar')->rules('nullable')
        ];
    }
}
