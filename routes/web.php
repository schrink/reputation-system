<?php

use App\Http\Controllers\AppStoreController;
use App\Http\Controllers\FaucetController;
use App\Http\Controllers\RepScore\QuestViewController;
use App\Http\Controllers\RepScore\WalletAddController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\SpoController;
use App\Http\Controllers\WalletLoginController;
use App\Http\Middleware\RepAuthenticate;
use App\Http\Middleware\RepCheckUserCompletion;
use App\Http\Middleware\RepRedirectIfAuthenticated;
use App\Http\Middleware\RepRedirectIfCompleted;
use App\Models\SocialAccount;
use CodeZero\StageFront\Middleware\RedirectIfStageFrontIsEnabled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\ToolsController;
use App\Http\Controllers\DownloadController;
use Inertia\Inertia;
use App\Http\Controllers\RepScore\HomeController;
use App\Http\Controllers\RepScore\DashboardController;
use App\Http\Controllers\RepScore\QuestController;
use App\Http\Controllers\RepScore\AFNSController;
use App\Http\Controllers\RepScore\IdentityController;
use App\Http\Controllers\RepScore\LeaderboardController;
use App\Http\Controllers\RepScore\ProfileController;
use App\Http\Controllers\RepScore\RoleController;
use App\Http\Controllers\RepScore\CardanoWalletController;
use App\Http\Controllers\RepScore\EventVoucherController;
use Laravel\Socialite\Facades\Socialite;

Route::domain(env('REP_DOMAIN'))->group(function () {
    Route::get('/banned', function() {
        $message = optional(\Illuminate\Support\Facades\Auth::user())->ban_message;
        return Inertia::render('Banned', [
            'title' => 'Account Banned',
            'message' => $message ?? 'Your account has been banned.'
        ]);
    })->name('rep.banned');

    Route::get('/', [HomeController::class, 'landing'])->name('rep.index')
        ->middleware(RepRedirectIfAuthenticated::class);

    Route::get('/events/token-2049', [EventVoucherController::class, 'index'])->name('rep.event-voucher');

    // Root route accessible to unauthenticated users
    Route::get('/app', [HomeController::class, 'index'])
        ->middleware(RepRedirectIfAuthenticated::class);

    Route::get('/terms-of-service', [HomeController::class, 'reputationTerms']);
    Route::get('/privacy-policy', [HomeController::class, 'reputationPrivacyPolicy']);

    // @todo repdrop no longer active, links removed
    /* Route::get('/airdrop-test-unreleased-$$$', function () {
        return redirect('/repdrop');
    });

    Route::get('/repdrop', [DashboardController::class, 'airdropIndex'])->name('rep.airdrop'); */

    // REPDROP PAGE TEST PREVIEW PATH (unreleased)
    // Route::get('/airdrop-test-unreleased-$$$', [DashboardController::class, 'airdropIndex'])->name('rep.airdrop');
    
    

    Route::post('/login/wallet', [WalletLoginController::class, 'login']);
    Route::get('/login/session', [WalletLoginController::class, 'getSession']);
    Route::get('/logout/session', [WalletLoginController::class, 'logoutSession']);
    Route::get('/login/create-account', [WalletLoginController::class, 'createAccountPage']);
    Route::post('/link-account', [WalletLoginController::class, 'linkAccount']);
    Route::get('/account-exists', [WalletLoginController::class, 'accountExists']);
    Route::post('/create-account', [WalletLoginController::class, 'createAccount']);
    Route::get('/siwe/nonce', [WalletLoginController::class, 'generateNonce']);
    
    // Social login routes
    Route::post('/login/social', [WalletLoginController::class, 'socialLogin']);
    Route::get('/social-onboarding', [WalletLoginController::class, 'socialOnboardingPage']);
    Route::post('/link-wallet-to-social', [WalletLoginController::class, 'linkWalletToSocial']);
    Route::post('/update-social-status', [WalletLoginController::class, 'updateSocialStatus']);
    
    // Test route for social login
    Route::get('/test-social', function() {
        $user = \Illuminate\Support\Facades\Auth::user();
        if (!$user) return 'No user logged in';
        
        return [
            'user_id' => $user->id,
            'email' => $user->email,
            'wallet_address' => $user->wallet_address,
            'account_type' => $user->resolveAccountType(),
            'is_social_only' => $user->isSocialOnlyUser(),
            'has_wallet_access' => $user->hasFullWalletAccess(),
            'afns' => $user->afns,
            'profile' => $user->profile
        ];
    });
    


    Route::get('auth/{provider}', [SocialAuthController::class, 'redirectToProvider']);
    Route::get('auth/{provider}/callback', [SocialAuthController::class, 'handleProviderCallback']);

    // Onboarding Routes: Accessible to authenticated users who haven't completed their profile
    Route::middleware([RepAuthenticate::class, RepCheckUserCompletion::class])->group(function () {
        Route::get('/name-service', [AFNSController::class, 'index'])->name('rep.afns');
        Route::post('/name-service', [AFNSController::class, 'register'])->name('rep.registerAfns');
        Route::get('/generate-identity', [IdentityController::class, 'generate'])->name('rep.generateIdentity');
        Route::post('/generate-identity', [IdentityController::class, 'store'])->name('rep.generateIdentityPost');
        Route::get('/select-role', [RoleController::class, 'select'])->name('rep.selectRole');
        Route::post('/select-role', [RoleController::class, 'store'])->name('rep.setRole');
    });

    // Protected Routes: Accessible to authenticated users with a complete profile
    Route::middleware([RepAuthenticate::class, RepRedirectIfCompleted::class])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('rep.dashboard');
        
        Route::get('/profile', [ProfileController::class, 'index'])->name('rep.profile');
        Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('rep.profile.edit');
        Route::get('/profile/{id}', [ProfileController::class, 'otherProfile'])->name('rep.profile.other');
        Route::get('/profile/{id}/achievements', [ProfileController::class, 'profileAchievements'])->name('rep.profile.achievements');
        
        Route::get('/score-calculation', [DashboardController::class, 'repScoreCalculation'])->name('rep.score-calculation');
        Route::post('/profile', [ProfileController::class, 'updateBio'])->name('rep.profile.updateBio');
        Route::put('/profile', [ProfileController::class, 'updateRole'])->name('rep.profile.updateRole');
        Route::put('/profile/preferred-gender', [ProfileController::class, 'updateGender'])->name('rep.profile.updatePreferredGender');
        Route::post('/profile/add-wallet', [ProfileController::class, 'addWallet'])->name('rep.profile.add-wallet');
        
        // Cardano wallet routes
        Route::post('/cardano-wallet/connect', [CardanoWalletController::class, 'connectWallet'])->name('rep.cardano-wallet.connect');
        Route::get('/cardano-wallet/check', [CardanoWalletController::class, 'checkExistingWallet'])->name('rep.cardano-wallet.check');
        Route::post('/cardano-wallet/change', [CardanoWalletController::class, 'changeWallet'])->name('rep.cardano-wallet.change');

        Route::get('/quests/{id}/legacy', [QuestViewController::class, 'viewSingleQuest'])->name('rep.quests-page');
        Route::get('/quests/{id}', [QuestViewController::class, 'viewQuestPage'])->name('rep.quests-one');
       // Route::get('/quests', [QuestViewController::class, 'listQuests'])->name('rep.quests-all');
        Route::post('/quests/social-login', [QuestController::class, 'socialLogin'])->name('rep.quest.socialLogin');
        Route::put('/user-rep-score-profile', [ProfileController::class, 'updateRepScoreProfile'])->name('user-rep-score-profile.update');
        
        // Route::get('/hall-of-fame-old', [LeaderboardController::class, 'index']);
        Route::get('/hall-of-fame', [LeaderboardController::class, 'indexUpdated'])->name('rep.leaderboard');

        Route::get('/quests', [QuestViewController::class, 'questsIndex'])->name('rep.quests-all');

        Route::post('/claim-streak', [QuestViewController::class, 'claimStreak'])->name('rep.claim-streak');

        // Account deletion for REP accounts (password optional when not set)
        // Use a unique path to avoid clashing with Jetstream's global DELETE /user
        Route::delete('/account-delete', [\App\Http\Controllers\RepScore\AccountDeletionController::class, 'destroy'])
            ->name('rep.current-user.destroy');
            
        Route::get('/hal8', function() {
            return Inertia::render('Hal8Chat');
        })->name('rep.hal8');
        
        // API routes for lazy loading
        Route::prefix('api')->group(function () {
            Route::get('/dashboard/recent-activities', [DashboardController::class, 'getRecentActivities'])->name('api.dashboard.recent-activities');
            Route::get('/dashboard/leaderboard', [DashboardController::class, 'getLeaderboardData'])->name('api.dashboard.leaderboard');
            Route::get('/dashboard/categories', [DashboardController::class, 'getCategoriesData'])->name('api.dashboard.categories');
            Route::get('/dashboard/uncompleted-quests', [DashboardController::class, 'getUncompletedQuestsData'])->name('api.dashboard.uncompleted-quests');
            
            Route::get('/profile/quests/{userId?}', [ProfileController::class, 'getProfileQuests'])->name('api.profile.quests');
            Route::get('/profile/achievements/{userId?}', [ProfileController::class, 'getProfileAchievements'])->name('api.profile.achievements');
            
            Route::get('/profile/stats/{userId?}', [ProfileController::class, 'getProfileStats'])->name('api.profile.stats');
        });
    });

    Route::middleware(['auth', 'can:superadmin'])->get('/quests/{quest}/preview', [QuestViewController::class, 'previewQuest'])->name('quests.preview');

    Route::middleware('auth')->get('/wallet-sign', [WalletAddController::class, 'sign'])->name('wallet.sign');
});

Route::domain(env('REP_DOMAIN'))->withoutMiddleware([RedirectIfStageFrontIsEnabled::class])->group(function () {
    Route::get('/fetch-svg', [HomeController::class, 'fetchSvg'])->withoutMiddleware([RedirectIfStageFrontIsEnabled::class]);

    Route::get('/badge/render', function (Request $request) {
        // List of allowed IP addresses, including localhost and server IPs (IPv4 and IPv6)
        $allowedIps = ['127.0.0.1', '::1', '49.12.71.233', '94.189.133.136', '2a01:4f8:c013:41ed::1']; // Added production IPv6

        // Debug logging removed - badge render working properly

        // Alternative checks for internal calls
        $userAgent = $request->header('User-Agent', '');
        $isBrowsershotRequest = str_contains(strtolower($userAgent), 'headlesschrome'); // Fixed: look for "headlesschrome" not separate "chrome" + "headless"
        
        // Check if IP is localhost or internal network
        $requestIp = $request->ip();
        $isLocalhost = in_array($requestIp, ['127.0.0.1', '::1', 'localhost']);
        $isInternalNetwork = str_starts_with($requestIp, '10.') || 
                            str_starts_with($requestIp, '192.168.') || 
                            str_starts_with($requestIp, '172.');
        
        // Allow if: 1) IP is in whitelist, 2) It's a Browsershot request, 3) It's localhost/internal
        if (!in_array($requestIp, $allowedIps) && !$isBrowsershotRequest && !$isLocalhost && !$isInternalNetwork) {
            Log::warning('Badge render access denied', [
                'request_ip' => $request->ip(),
                'allowed_ips' => $allowedIps,
                'user_agent' => $userAgent,
                'is_browsershot' => $isBrowsershotRequest,
                'is_localhost' => $isLocalhost,
                'is_internal_network' => $isInternalNetwork
            ]);
            abort(403, 'Unauthorized access.');
        }

        $badgeDataEncoded = $request->query('badgeData');

        if (!$badgeDataEncoded) {
            return abort(400, 'badgeData parameter is missing.');
        }

        // Decode the Base64 data
        $badgeDataJson = base64_decode($badgeDataEncoded);
        $badgeData = json_decode($badgeDataJson, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Failed to decode badgeData JSON', ['error' => json_last_error_msg(), 'data' => $badgeDataJson]);
            $badgeData = null;
        }

        // Optional: Log the badgeData for debugging
        Log::info('Badge Data:', $badgeData ?? []);

        return Inertia::render('RepScore/BadgeRender', ['badgeData' => $badgeData]);

    })->name('rep.badge')->withoutMiddleware([RedirectIfStageFrontIsEnabled::class]);
});

Route::get('/terms-of-service', [HomeController::class, 'developersTerms']);
Route::get('/privacy-policy', [HomeController::class, 'developersPrivacyPolicy']);

Route::post('/faucet', [FaucetController::class, 'requestTokens'])->name('faucet.submit')->middleware('throttle:10,1');
Route::post('/delegate', [FaucetController::class, 'delegate'])->name('delegate.submit')->middleware('throttle:3,1');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    Route::get('/spo', [SpoController::class, 'index'])->name('spo.index');
    Route::get('/spo/create', [SpoController::class, 'create'])->name('spo.create');
    Route::put('/spo', [SpoController::class, 'store'])->name('spo.store');
    Route::get('/spo/{spo}/edit', [SpoController::class, 'edit'])->name('spo.edit');
    Route::get('/spo/{spo}/delete', [SpoController::class, 'destroy'])->name('spo.delete');
    Route::get('/spo/{id}/download', [SpoController::class, 'downloadMetadata'])->name('spo.download');
});

Route::get('/spo/{spo}', [SpoController::class, 'show'])->name('spo.show');
Route::get('/spo/{spo}/extended', [SpoController::class, 'extended'])->name('spo.extended');

Route::get('/documentation/{slug?}', [DocumentationController::class, 'show'])->name('docs.show');
Route::get('/tools', [ToolsController::class, 'show'])->name('tools.show');

// download

// Files:
// - prime-public-testnet-tools-v4-beta-0.tar.gz
Route::get('/download/{filename}', [DownloadController::class, 'download'])->name('download.image');

Route::domain(env('APPS_DOMAIN'))->middleware(['auth', 'web'])->group(function () {
    Route::get('/', [AppStoreController::class, 'apps'])->name('appstore.apps');
    Route::get('/submit', [AppStoreController::class, 'submit'])->name('appstore.submit');
    Route::get('/apps/{app}', [AppStoreController::class, 'single'])->name('apps.single');
    Route::get('/highlights', [AppStoreController::class, 'highlights'])->name('appstore.highlights');
    Route::get('/coming-soon', [AppStoreController::class, 'comingSoon'])->name('appstore.comingSoon');
});

Route::post('/login/wallet', [WalletLoginController::class, 'login']);

Route::get('/', function () {
    // dispatch(new \App\Jobs\SendNexusBridgeTransaction("0x0"));
    return Inertia::render('Welcome');
})->name('home');

Route::get('auth/telegram', function () {
    return Socialite::driver('telegram')->stateless()->redirect();
});

// Handle callback
Route::get('auth/telegram/callback', function () {
    // Retrieve user data from Socialite
    $socialUser = Socialite::driver('telegram')->stateless()->user();

    Auth::login(\App\Models\User::first());
    // Get the currently authenticated user (assuming they are logged in)
    $user = Auth::user();

    if ($user) {
        // Create or update the social account record
        SocialAccount::updateOrCreate(
            [
                'user_id' => $user->id,
                'provider' => 'telegram',
                'provider_id' => $socialUser->getId(),
            ],
            [
                'access_token' => $socialUser->token,
                'refresh_token' => $socialUser->refreshToken ?? null,
            ]
        );

        return response()->json([
            'message' => 'Telegram account linked successfully!',
        ]);
    } else {
        // Optionally handle the case if no user is logged in
        return response()->json([
            'error' => 'User not authenticated.',
        ], 401);
    }
});

// Error test routes
Route::get('/errors', [\App\Http\Controllers\ErrorTestController::class, 'index'])->name('errors.index');
Route::get('/errors/show/{code}', [\App\Http\Controllers\ErrorTestController::class, 'show'])->name('errors.show');
Route::get('/errors/trigger/{code}', [\App\Http\Controllers\ErrorTestController::class, 'trigger'])->name('errors.trigger');

// Test routes for error pages
Route::get('/test/404', function () {
    return \Inertia\Inertia::render('404')
        ->toResponse(request())
        ->setStatusCode(404);
})->name('test.404');

Route::get('/test/500', function () {
    return \Inertia\Inertia::render('500')
        ->toResponse(request())
        ->setStatusCode(500);
})->name('test.500');

Route::get('/test/403', function () {
    return \Inertia\Inertia::render('403')
        ->toResponse(request())
        ->setStatusCode(403);
})->name('test.403');

Route::get('/test/503', function () {
    return \Inertia\Inertia::render('503')
        ->toResponse(request())
        ->setStatusCode(503);
})->name('test.503');

// Add this at the very bottom of your routes file
// This fallback route will catch any routes that don't match any of the defined routes
Route::fallback(function () {
    return \Inertia\Inertia::render('404')
        ->toResponse(request())
        ->setStatusCode(404);
});

Route::get('/api/nonce', [WalletLoginController::class, 'generateNonce']);

// Debug route for category calculation differences
Route::get('/debug-category/{userId}', function($userId) {
    $controller = new \App\Http\Controllers\RepScore\ProfileController();
    $reflection = new ReflectionClass($controller);
    
    $statsMethod = $reflection->getMethod('getCachedCategoryStats');
    $statsMethod->setAccessible(true);
    $categoryStats = $statsMethod->invoke($controller, $userId);
    
    $activitiesMethod = $reflection->getMethod('getCachedCategoryActivities');
    $activitiesMethod->setAccessible(true);
    $categoryActivities = $activitiesMethod->invoke($controller, $userId);
    
    // Calculate sum from activities for comparison
    $activitiesSums = [];
    foreach ($categoryActivities as $categoryId => $activities) {
        $activitiesSums[$categoryId] = array_sum(array_column($activities, 'totalPoints'));
    }
    
    return response()->json([
        'categoryStats' => $categoryStats,
        'categoryActivities' => $categoryActivities,
        'activitiesSums' => $activitiesSums,
        'differences' => array_map(function($categoryId) use ($categoryStats, $activitiesSums) {
            $statTotal = $categoryStats[$categoryId]['totalPoints'] ?? 0;
            $activityTotal = $activitiesSums[$categoryId] ?? 0;
            return [
                'stat_total' => $statTotal,
                'activity_total' => $activityTotal,
                'difference' => $statTotal - $activityTotal
            ];
        }, array_keys($categoryStats))
    ]);
});

// Nova Quest Generation Routes
Route::middleware(['nova'])->prefix('nova-api')->group(function () {
    Route::get('/quest-generation', [App\Http\Controllers\Nova\QuestGenerationController::class, 'index'])->name('nova.quest-generation');
    Route::post('/quest-generation/generate', [App\Http\Controllers\Nova\QuestGenerationController::class, 'generate'])->name('nova.quest-generation.generate');
});




