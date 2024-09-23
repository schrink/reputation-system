<?php

namespace App\Nova;

use Ebess\AdvancedNovaMediaLibrary\Fields\Media;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\BelongsTo;

use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Resource;
use Whitecube\NovaFlexibleContent\Flexible;

class QuestStep extends Resource
{
    public static $model = \App\Models\QuestStep::class;

    public static $title = 'name';


    public static function label()
    {
        return "Steps";
    }

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make('Quest'),

            Text::make('Name')
                ->sortable()
                ->rules('required', 'max:255'),

            Textarea::make('Description')->rules('nullable'),

            Text::make('Script Path', 'script_path')
                ->nullable()
                ->rules('nullable'),

            Flexible::make('Script Parameters', 'script_params')
                ->addLayout('Parameter', 'parameter', [
                    Text::make('Key')
                        ->rules('required', 'max:255'),

                    Text::make('Value')
                        ->rules('required', 'max:255'),
                ])
                ->button('Add Parameters')
                ->rules('nullable'),

            Media::make('Media File')->rules('nullable'), // Optional media field
        ];
    }
}
