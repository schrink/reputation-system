<?php

namespace App\Nova;

use Ebess\AdvancedNovaMediaLibrary\Fields\Media;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\KeyValue;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Url;
use Laravel\Nova\Panel;
use Laravel\Nova\Http\Requests\NovaRequest;
use Whitecube\NovaFlexibleContent\Flexible;


class App extends Resource
{
    public static $model = \App\Models\App::class;

    public static $title = 'title';

    public static $search = [
        'id', 'title', 'description', 'tags'
    ];

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make('Title')
                ->sortable()
                ->rules('required', 'max:255'),

            Textarea::make('Description'),

            BelongsTo::make('Category', 'category', AppCategory::class)
                ->sortable()
                ->rules('required'),

            Text::make('Tags'),

            Url::make('UI URL', 'ui_url'),
            Url::make('GitHub Repo', 'github_repo'),

            Boolean::make('Apex Join', 'apex_join'),
            Boolean::make('Apex Nexus', 'apex_nexus'),

            Textarea::make('Text Tutorial'),

            // Spatie Media Library
            Media::make('Cover Image')->required(),
            Media::make('Thumbnail')->required(),
            Media::make('Screens')->multiple()->rules('nullable'),

            // App Rating Section
            new Panel('Audience Rating', $this->audienceFields()),

            // Version Information
            Text::make('Version Number'),

            Media::make('Version Screens')
                ->multiple()->nullable(),

            Flexible::make('Contracts')
                ->addLayout('Contract', 'contract', [
                    Text::make('Contract Title', 'title')
                        ->rules('required', 'max:255'),

                    Text::make('Contract Address', 'address')
                        ->rules('required', 'max:42')
                        ->placeholder('0x...'),

                    Select::make('Network')
                        ->options([
                            'nexus_join' => 'Nexus Join',
                            'nexus' => 'Nexus',
                            'vector' => 'Vector',
                            'vector_testnet' => 'Vector Testnet',
                        ])
                        ->rules('required'),
                ])
                ->button('Add Contract')
                ->nullable(),

            Textarea::make('Feature List'),

            Date::make('Release Date', 'release_date'),
            Boolean::make('Available Now'),

            Boolean::make('Create Version Announcement', 'create_version_announcement'),
            Textarea::make('Version Announcement Text'),
            Media::make('Version Announcement Cover Image')
                ->rules('nullable'),
        ];
    }

    protected function audienceFields()
    {
        return [
            Boolean::make('Child Friendly', 'child_friendly'),
            Boolean::make('Gambling'),
            Boolean::make('Explicit Language', 'explicit_language'),
            Boolean::make('Explicit Visuals', 'explicit_visuals'),
        ];
    }
}
