<?php

namespace App\Nova;

use App\Nova\Metrics\AverageScoreOfCitizenMasonSentinel;
use App\Nova\Metrics\TotalCitizenScore;
use App\Nova\Metrics\TotalMasonScore;
use App\Nova\Metrics\TotalSentinelScore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Gravatar;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\MorphToMany;
use Laravel\Nova\Fields\Password;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Fields\DateTime;

// use Laravel\Nova\Actions\ExportAsCsv;
use App\Nova\Actions\ExportAllCsv;
use App\Nova\Actions\ExportAllSpoCsv;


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

            Text::make('Affiliated Entity'),
            Text::make('Discord Username'),
            Text::make('Social Media Handles'),
            Boolean::make('Builder'),
            Boolean::make('SPO'),
            Boolean::make('Developer'),
            Boolean::make('Community'),
            Text::make('Running Project'),
            Text::make('Testnet Ticker'),
            DateTime::make('Email Verified At')->onlyOnDetail(),

            MorphToMany::make('Roles', 'roles', \Sereny\NovaPermissions\Nova\Role::class),
            MorphToMany::make('Permissions', 'permissions', \Sereny\NovaPermissions\Nova\Permission::class),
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
        return [
            ExportAllCsv::make()->canSee(function ($request) {
                return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
            }),
            ExportAllSpoCsv::make()->canSee(function ($request) {
                return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
            }),
        ];
    }

    public static function authorizedToView(Request $request, $model)
    {
        return $request->user()->can('view user');
    }

    public static function authorizedToUpdate(Request $request, $model)
    {
        return $request->user()->can('update user');
    }

    public static function authorizedToDelete(Request $request, $model)
    {
        return $request->user()->can('delete user');
    }

    public static function authorizedToCreate(Request $request)
    {
        return $request->user()->can('create user');
    }


}
