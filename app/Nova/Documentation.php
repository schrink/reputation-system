<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Slug;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Markdown;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Http\Requests\NovaRequest;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Storage;

class Documentation extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Documentation>
     */
    public static $model = \App\Models\Documentation::class;

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'title';


    public static function label()
    {
        return 'Documentation';
    }


    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'id', 'title', 'content', 'role', 'version'
    ];

    /**
     * Get the fields displayed by the resource.
     *
     * @param \Laravel\Nova\Http\Requests\NovaRequest $request
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        $roles = Role::all();
        $r = [
            'guest' => 'public',
            'admin' => 'admin',
        ];

        return [
            ID::make()->sortable(),
            Text::make('Title')
                ->sortable()
                ->rules('required', 'max:255'),
            Slug::make('Slug')
                ->from('Title')
                ->rules('required', 'max:255'),
            Image::make('Hero Image', 'hero_image')
                ->disk('public')
                ->path('hero_images') // Optional: specify a subdirectory within the disk
                ->prunable() // Optional: allows deleting the file if the model is deleted
                ->rules('image', 'max:2048')
                ->showOnDetail() // To display on the detail view
                ->showOnIndex(), // To display on the index view, // Validation rules
            Markdown::make('Content')
                ->withFiles('public')
                ->rules('required')->alwaysShow(),
            Select::make('Visible to', 'role')
                ->options($r)
                ->default('guest')
                ->rules('required'),
            Boolean::make('Show in legacy docs menu', 'legacy_menu')
                ->help('When off, this doc is only available via the new developer portal API (not in old sidebar).')
                ->default(true),
            BelongsTo::make('Version')
                ->rules('required')
                ->default(function ($request) {
                    return $this->version_id ?? \App\Models\Version::orderBy('version_number', 'desc')->first()->id;
                }),
            BelongsTo::make('Last Edited By', 'user', User::class)->onlyOnDetail(),
            DateTime::make('Last Edited At')->onlyOnDetail(),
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
