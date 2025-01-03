<?php

namespace App\Nova;

use App\Nova\Actions\ExportAllCsv;
use App\Nova\Actions\ExportAllSpoCsv;
use App\Nova\Filters\SpoFilter;
use Illuminate\Validation\Rules;
use Laravel\Nova\Actions\ExportAsCsv;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\Gravatar;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\MorphToMany;
use Laravel\Nova\Fields\Password;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Panel;
use Laravel\Nova\Http\Requests\NovaRequest;

class User extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\User>
     */
    public static $model = \App\Models\User::class;

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'name';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'id', 'name', 'email',
    ];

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

            Gravatar::make()->maxWidth(50),

            Text::make('Name')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make('Email')
                ->sortable()
                ->rules('required', 'email', 'max:254')
                ->creationRules('unique:users,email')
                ->updateRules('unique:users,email,{{resourceId}}'),

            Password::make('Password')
                ->onlyOnForms()
                ->creationRules('required', Rules\Password::defaults())
                ->updateRules('nullable', Rules\Password::defaults()),

            new Panel('Profile Information', $this->profileFields()),

            DateTime::make('Email Verified At')->onlyOnDetail(),

            MorphToMany::make('Roles', 'roles', \Sereny\NovaPermissions\Nova\Role::class),
            MorphToMany::make('Permissions', 'permissions', \Sereny\NovaPermissions\Nova\Permission::class),
        ];
    }

    /**
     * Get the profile fields.
     *
     * @return array
     */
    protected function profileFields()
    {
        return [
            Text::make('Affiliated Entity', 'profile->affiliated_entity')
                ->nullable()
                ->rules('max:255'),

            Text::make('Discord Username', 'profile->discord_username')
                ->nullable()
                ->rules('max:255'),

            Text::make('Social Media Handles', 'profile->social_media_handles')
                ->nullable(),

            Boolean::make('Builder', 'profile->builder')
                ->nullable(),

            Boolean::make('SPO', 'profile->spo')
                ->nullable(),

            Boolean::make('Developer', 'profile->developer')
                ->nullable(),

            Boolean::make('Community', 'profile->community')
                ->nullable(),

            Text::make('Running Project', 'profile->running_project')
                ->nullable()
                ->rules('max:255'),

            Text::make('Testnet Ticker', 'profile->testnet_ticker')
                ->nullable()
                ->rules('max:255'),

            Text::make('Mainnet Address', 'profile->mainnet_address')
                ->nullable()
                ->rules('max:255'),

            Text::make('Mainnet Ticker', 'profile->mainnet_ticker')
                ->nullable()
                ->rules('max:255'),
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
        return [
            new SpoFilter,
        ];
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
        return [
//            ExportAllCsv::make()->canSee(function ($request) {
//                return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
//            }),
//            ExportAllSpoCsv::make()->canSee(function ($request) {
//                return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
//            }),

            ExportAsCsv::make()->withFormat(function ($model) {
                return [
                    'ID' => $model->getKey(),
                    'Name' => $model->name,
                    'Email Address' => $model->email,
                    'Affiliated Entity' => $model->profile['affiliated_entity'] ?? '',
                    'Discord Username' => $model->profile['discord_username'] ?? '',
                    'Social Media Handles' => $model->profile['social_media_handles'] ?? '',
                    'Builder' => $model->profile['builder'] ?? false ? 'Yes' : 'No',
                    'SPO' => $model->profile['spo'] ?? false ? 'Yes' : 'No',
                    'Developer' => $model->profile['developer'] ?? false ? 'Yes' : 'No',
                    'Community' => $model->profile['community'] ?? false ? 'Yes' : 'No',
                    'Running Project' => $model->profile['running_project'] ?? '',
                    'Testnet Ticker' => $model->profile['testnet_ticker'] ?? '',
                    'Mainnet Address' => $model->profile['mainnet_address'] ?? '',
                    'Mainnet Ticker' => $model->profile['mainnet_ticker'] ?? '',
                ];
            })->canSee(function ($request) {
                return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
            }),
        ];
    }
}
