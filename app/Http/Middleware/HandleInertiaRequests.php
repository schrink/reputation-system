<?php

namespace App\Http\Middleware;

use App\Models\ReputationScoreCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;
use Illuminate\Support\Facades\Session;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'mainMenu' => nova_get_menu_by_slug('header'),
            'repScoreCategories' => fn() => Cache::rememberForever('rep_score_categories', function () {
                return ReputationScoreCategory::all()->map(function ($category) {
                    // Add avatar URLs based on score ranges
                    $category->avatarUrls = [
                        'default' => $category->getFirstMediaUrl('avatar'), // Default avatar
                        '1_2' => $category->getFirstMediaUrl('avatar_1_2') ?: $category->getFirstMediaUrl('avatar'),
                        '3_4' => $category->getFirstMediaUrl('avatar_3_4') ?: $category->getFirstMediaUrl('avatar'),
                        '5_6' => $category->getFirstMediaUrl('avatar_5_6') ?: $category->getFirstMediaUrl('avatar'),
                        '7_8' => $category->getFirstMediaUrl('avatar_7_8') ?: $category->getFirstMediaUrl('avatar'),
                        '9_10' => $category->getFirstMediaUrl('avatar_9_10') ?: $category->getFirstMediaUrl('avatar'),
                    ];

                    // Return the modified category with avatar URLs
                    return $category;
                });
            }),
            'flash' => [
                'status' => Session::get('status'),
                'success' => Session::get('success'),
                'error' => Session::get('error'),
            ]
        ]);
    }
}
