<?php

namespace App\Http\Middleware;

use App\Models\ReputationScoreCategory;
use App\Models\SocialAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Closure;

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
        // Cache::forget('rep_score_categories'); // @todo nik MUST DO - remove this in prod
        
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user()
            ],
            'mainMenu' => nova_get_menu_by_slug('header'),
            'repScoreCategories' => fn() => Cache::rememberForever('rep_score_categories', function () {
                return ReputationScoreCategory::all()->map(function ($category) {
                    $category->avatarUrls = [
                        // default avatar
                        'default' => $category->getAvatarConversionUrls(), // Default avatar with all conversions
                        
                        // masculine avatars
                        '1_2' => $category->getAvatarConversionUrls('1_2') ?: $category->getAvatarConversionUrls(),
                        '3_4' => $category->getAvatarConversionUrls('3_4') ?: $category->getAvatarConversionUrls(),
                        '5_6' => $category->getAvatarConversionUrls('5_6') ?: $category->getAvatarConversionUrls(),
                        '7_8' => $category->getAvatarConversionUrls('7_8') ?: $category->getAvatarConversionUrls(),
                        '9_10' => $category->getAvatarConversionUrls('9_10') ?: $category->getAvatarConversionUrls(),

                        // feminine avatars
                        '1_2_feminine' => $category->getAvatarConversionUrls('1_2_feminine') ?: $category->getAvatarConversionUrls(),
                        '3_4_feminine' => $category->getAvatarConversionUrls('3_4_feminine') ?: $category->getAvatarConversionUrls(),
                        '5_6_feminine' => $category->getAvatarConversionUrls('5_6_feminine') ?: $category->getAvatarConversionUrls(),
                        '7_8_feminine' => $category->getAvatarConversionUrls('7_8_feminine') ?: $category->getAvatarConversionUrls(),
                        '9_10_feminine' => $category->getAvatarConversionUrls('9_10_feminine') ?: $category->getAvatarConversionUrls(),
                    ];

                    return $category;
                });
            }),
            'wallets' => fn() => auth()->check()
                ? SocialAccount::where('user_id', auth()->id())
                    ->whereIn('provider', ['nexus', 'prime', 'vector'])
                    ->get()->map(function ($wallet) {
                        return [
                            'network' => $wallet->provider,
                            'address' => strtolower($wallet->provider_id),
                        ];
                    })
                : [],
            'domain' => 'https://' . env('REP_DOMAIN'),
            'rep_domain' => env('REP_DOMAIN'),
            'notifications' => fn() => auth()->check()
                ? auth()->user()->unreadNotifications()->limit(5)->get()->map(function ($notification) {
                    return [
                        'id' => $notification->id,
                        'type' => $notification->type,
                        'data' => $notification->data,
                        'read_at' => $notification->read_at,
                        'created_at' => $notification->created_at,
                    ];
                })
                : [],
            'flash' => [
                'status' => Session::get('status'),
                'success' => Session::get('success'),
                'error' => Session::get('error'),
                'milestone' => Session::get('milestone'),
            ]
        ]);
    }

    public function rootView(Request $request): string
    {
        return 'app';
    }
}
