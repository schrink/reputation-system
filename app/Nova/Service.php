<?php

namespace App\Nova;

use Ebess\AdvancedNovaMediaLibrary\Fields\Media;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Fields\URL;
use Whitecube\NovaFlexibleContent\Flexible;

class Service extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Service>
     */
    public static $model = \App\Models\Service::class;

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'title';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = ['id', 'title', 'service_type_id'];

    /**
     * Get the fields displayed by the resource.
     *
     * @param \Laravel\Nova\Http\Requests\NovaRequest $request
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make('Title')
                ->sortable()
                ->rules('required', 'max:255'),

            BelongsTo::make('Service Type', 'serviceType', ServiceType::class)
                ->sortable()
                ->rules('required'),

            Textarea::make('Description')
                ->sortable()
                ->rules('required'),

            Media::make('How to use this service?', 'how_to_use_video')
                ->nullable(),

             Url::make('Service Repository URL', 'service_repository_url')
                ->help('URL to the service repository'),


            Url::make('ABI JSON URL', 'abi_json_url')
                ->help('URL to download ABI JSON'),

            Flexible::make('Contract Addresses')
                ->addLayout('Contract Address', 'contract_address', [
                    Select::make('Network')
                        ->options([
                            'nexus_join' => 'Nexus Join',
                            'nexus' => 'Nexus',
                            'vector' => 'Vector',
                            'vector_testnet' => 'Vector Testnet',
                        ])
                        ->rules('required'),

                    Text::make('Address', 'address')
                        ->rules('required', 'max:42')
                        ->placeholder('0x...'),
                ])
                ->button('Add Contract Address')
                ->nullable(),

            Flexible::make('API Reference')
                ->addLayout('API Method', 'api_method', [
                    Text::make('Method', 'method')
                        ->rules('required', 'max:255'),

                    Textarea::make('Description', 'description'),

                    Flexible::make('Parameters', 'parameters')
                        ->addLayout('Parameter', 'parameter', [
                            Text::make('Name', 'name')->rules('required'),
                            Text::make('Type', 'type')->rules('required'),
                        ])
                        ->button('Add Parameter')
                        ->nullable(),

                    Text::make('Returns', 'returns')->nullable(),
                    Text::make('Events', 'events')->nullable(),
                ])
                ->button('Add API Method')
                ->nullable(),
        ];
    }

    /**
     * Get the cards available for the request.
     *
     * @param \Laravel\Nova\Http\Requests\NovaRequest $request
     * @return array
     */
    public function cards(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the filters available for the resource.
     *
     * @param \Laravel\Nova\Http\Requests\NovaRequest $request
     * @return array
     */
    public function filters(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the lenses available for the resource.
     *
     * @param \Laravel\Nova\Http\Requests\NovaRequest $request
     * @return array
     */
    public function lenses(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the actions available for the resource.
     *
     * @param \Laravel\Nova\Http\Requests\NovaRequest $request
     * @return array
     */
    public function actions(NovaRequest $request)
    {
        return [];
    }
}
