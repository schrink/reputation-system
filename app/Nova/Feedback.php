<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\KeyValue;

class Feedback extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var string
     */
    public static $model = 'App\\Models\\Feedback';

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'id';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'id', 'type', 'message', 'user_info->user_id'
    ];

    /**
     * Get the fields displayed by the resource.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),

            Text::make('Type')
                ->rules('required', 'max:255'),

            Textarea::make('Message')
                ->rules('required'),

            KeyValue::make('User Info')
                ->rules('json')
                ->hideFromIndex(),

            Text::make('User ID', function () {
                return $this->user_info['user_id'] ?? 'N/A';
            })->onlyOnIndex(),

            Text::make('Language', function () {
                return $this->user_info['language'] ?? 'N/A';
            })->onlyOnIndex(),

            Text::make('Screenshot', function () {
                $screenshot = $this->user_info['screenshot'] ?? null;
                if ($screenshot) {
                    $url = asset($screenshot); // Generates a full URL for the screenshot
                    return "<a href='{$url}' target='_blank'>View Screenshot</a>";
                }
                return 'N/A';
            })->asHtml()->onlyOnIndex(),

            Text::make('URL', function () {
                return $this->user_info['url'] ?? 'N/A';
            })->onlyOnDetail(),

            Boolean::make('Reviewed')
                ->sortable(),

            DateTime::make('Created At')
                ->exceptOnForms(),

            DateTime::make('Updated At')
                ->exceptOnForms(),
        ];
    }

    /**
     * Get the cards available for the request.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function cards(Request $request)
    {
        return [];
    }

    /**
     * Get the filters available for the resource.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function filters(Request $request)
    {
        return [];
    }

    /**
     * Get the lenses available for the resource.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function lenses(Request $request)
    {
        return [];
    }

    /**
     * Get the actions available for the resource.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function actions(Request $request)
    {
        return [];
    }
}
