<?php

namespace App\Nova;

use App\Models\BadgeElement as BadgeElementModel;
use enshrined\svgSanitize\Sanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Resource;


class BadgeElement extends Resource
{
    public static $model = BadgeElementModel::class;

    public static $title = 'name';

    public static $search = [
        'id', 'name', 'type',
    ];

    public function resolveStorageDisk($resource, $attribute = null)
    {
        return $resource->type === 'background'
            ? 'badge_elements_backgrounds'
            : 'badge_elements_figures';
    }

    public function fields(Request $request)
    {
        return [
            ID::make()->sortable(),

            Text::make(__('Name'), 'name')
                ->sortable()
                ->rules('required', 'max:255'),

            Select::make(__('Type'), 'type')
                ->options([
                    'background' => 'Background',
                    'figure' => 'Figure',
                ])
                ->rules('required')
                ->displayUsingLabels(),

            Image::make(__('SVG File'), 'file_path')
                ->disk('public') // Set a default disk to avoid errors
                ->path('/') // Store in the root of the disk's directory
                ->store(function (Request $request, $model) {
                    $disk = $model->type === 'background' ? 'badge_elements_backgrounds' : 'badge_elements_figures';
                    $file = $request->file('file_path');
                    $filename = uniqid() . '-' . $file->getClientOriginalName();

                    // Sanitize SVG content
                    $sanitizer = new Sanitizer();
                    $dirtySVG = file_get_contents($file->getRealPath());
                    $cleanSVG = $sanitizer->sanitize($dirtySVG);

                    // Store the sanitized SVG
                    Storage::disk($disk)->put($filename, $cleanSVG);

                    return [
                        'file_path' => $filename,
                    ];
                })
                ->preview(function ($value, $disk, $model) {
                    $disk = $model->type === 'background' ? 'badge_elements_backgrounds' : 'badge_elements_figures';
                    return Storage::disk($disk)->url($value);
                })
                ->thumbnail(function ($value, $disk, $model) {
                    $disk = $model->type === 'background' ? 'badge_elements_backgrounds' : 'badge_elements_figures';
                    return Storage::disk($disk)->url($value);
                })
                ->creationRules('required', 'file', 'mimes:svg', 'max:1024')
                ->updateRules('nullable', 'file', 'mimes:svg', 'max:1024'),
        ];
    }
}
