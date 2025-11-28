<?php

namespace App\Nova;

use App\Nova\Metrics\AverageScoreOfCitizenMasonSentinel;
use App\Nova\Metrics\TotalCitizenScore;
use App\Nova\Metrics\TotalMasonScore;
use App\Nova\Metrics\TotalSentinelScore;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class ReputationUser extends Resource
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


    public static function label()
    {
        return 'Users';
    }

    public static $search = [
        'id', 'name', 'afns', 'wallet_address'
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


            Text::make('Name')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make('Afns')
                ->sortable()
                ->rules('required', 'max:255')->onlyOnForms(),

            Text::make('Afns', function () {
                return $this->afns . ".apex";
            })->hideWhenCreating()->hideWhenUpdating(),

            Text::make('Wallet', 'wallet_address')
                ->sortable()
                ->rules('required', 'max:255'),

            //Code::make('Profile')->json(),

            Text::make('Profile Address', 'profile->profile_address')
                ->nullable()
                ->rules('max:255'),

            Text::make('Preferred Role', function () {
                $roles = [
                    1 => 'Citizen',
                    2 => 'Mason',
                    3 => 'Sentinel',
                    4 => 'Senator',
                ];

                $preferredRole = $this->profile['preferredRole'] ?? null;

                return $roles[$preferredRole] ?? 'None';
            })->exceptOnForms(),

            Select::make('Preferred Role', 'profile->preferredRole')
                ->options([
                    1 => 'Citizen',
                    2 => 'Mason',
                    3 => 'Sentinel',
                    4 => 'Senator',
                ])
                ->nullable()->onlyOnForms(),

            // Preferred Gender -> determins which avatar gender is shown for this user
            Select::make('Preferred Gender', 'profile->preferredGender')
                ->placeholder('Choose an option (default: "Masculine")')
                ->options([
                    'masculine' => 'Masculine',
                    'feminine' => 'Feminine',
                ])
                ->nullable()->onlyOnForms(),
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
        return [
            (new TotalCitizenScore)->onlyOnDetail()->withMeta(['userId' => $this->id]),
            (new TotalMasonScore)->onlyOnDetail()->withMeta(['userId' => $this->id]),
            (new TotalSentinelScore)->onlyOnDetail()->withMeta(['userId' => $this->id]),
            (new AverageScoreOfCitizenMasonSentinel)->onlyOnDetail()->withMeta(['userId' => $this->id]),
        ];
    }

    public static function indexQuery(NovaRequest $request, $query)
    {

        $query = $query->where([
            ['afns', '!=', null],
        ]);

        return $query;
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
