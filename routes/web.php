<?php

use App\Http\Controllers\AppStoreController;
use App\Http\Controllers\FaucetController;
use App\Http\Controllers\RepScoreController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\SpoController;
use App\Http\Controllers\WalletLoginController;
use App\Http\Middleware\RepAuthenticate;
use App\Http\Middleware\RepCheckUserCompletion;
use App\Http\Middleware\RepRedirectIfAuthenticated;
use App\Http\Middleware\RepRedirectIfCompleted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\ToolsController;
use App\Http\Controllers\DownloadController;


Route::domain('rep.apex-faucet.test')->group(function () {
    // Root route accessible to unauthenticated users
    Route::get('/', [RepScoreController::class, 'index'])
        ->name('rep.index')
        ->middleware(RepRedirectIfAuthenticated::class);

    Route::post('/login/wallet', [WalletLoginController::class, 'login']);

    Route::get('auth/{provider}', [SocialAuthController::class, 'redirectToProvider']);
    Route::get('auth/{provider}/callback', [SocialAuthController::class, 'handleProviderCallback']);


    // Setup routes, accessible to authenticated users who haven't completed their profile
    Route::middleware([RepAuthenticate::class, RepRedirectIfCompleted::class])->group(function () {
        Route::get('/name-service', [RepScoreController::class, 'afns'])->name('rep.afns');
        Route::post('/name-service', [RepScoreController::class, 'registerAfns'])->name('rep.registerAfns');
        Route::get('/generate-identity', [RepScoreController::class, 'generateIdentity'])->name('rep.generateIdentity');
        Route::post('/generate-identity', [RepScoreController::class, 'generateIdentityPost'])->name('rep.generateIdentityPost');

        Route::get('/select-role', [RepScoreController::class, 'selectRole'])->name('rep.selectRole');
        Route::post('/select-role', [RepScoreController::class, 'setRole'])->name('rep.setRole');

    });

    // Protected routes, accessible to authenticated users with a complete profile
    Route::middleware([RepAuthenticate::class, RepCheckUserCompletion::class])->group(function () {
        Route::get('/dashboard', [RepScoreController::class, 'dashboard'])->name('rep.dashboard');
        Route::get('/profile', [RepScoreController::class, 'profile'])->name('rep.profile');
        Route::get('/profile/edit', [RepScoreController::class, 'profileEdit'])->name('rep.profile.edit');
        Route::post('/profile', [RepScoreController::class, 'updateBio'])->name('rep.profile.updateBio');
        Route::get('/quests', [RepScoreController::class, 'quests'])->name('rep.quests');
    });

    // Public route, accessible to all users
    Route::get('/hall-of-fame', [RepScoreController::class, 'leaderboard'])->name('rep.leaderboard');

});

Route::get('/badge/render', function (Request $request) {
    // List of allowed IP addresses, including localhost
    $allowedIps = ['127.0.0.1', '::1']; // Add server IP if necessary

    // Check if the request IP is in the allowed list
    if (!in_array($request->ip(), $allowedIps)) {
        abort(403, 'Unauthorized access.');
    }

    $badgeData = json_decode($request->query('badgeData'), true);
    return Inertia::render('RepScore/BadgeRender', ['badgeData' => $badgeData]);
})->name('rep.badge');

Route::post('/faucet', [FaucetController::class, 'requestTokens'])->name('faucet.submit');
Route::post('/delegate', [FaucetController::class, 'delegate'])->name('delegate.submit');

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


Route::domain('apps.apex-faucet.test')->middleware(['auth', 'web'])->group(function () {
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
