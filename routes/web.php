<?php

use App\Http\Controllers\AppStoreController;
use App\Http\Controllers\FaucetController;
use App\Http\Controllers\RepScoreController;
use App\Http\Controllers\SpoController;
use App\Http\Controllers\WalletLoginController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\ToolsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DownloadController;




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

Route::domain('rep.apex-faucet.test')->group(function () {
    Route::get('/', [RepScoreController::class, 'index'])->name('rep.index');
    Route::post('/login/wallet', [WalletLoginController::class, 'login']);
    Route::group(['middleware' => ['auth', 'web']], function () {
        Route::get('/afns', [RepScoreController::class, 'afns'])->name('rep.afns');
    });
});

Route::post('/login/wallet', [WalletLoginController::class, 'login']);

Route::get('/', function () {
   // dispatch(new \App\Jobs\SendNexusBridgeTransaction("0x0"));
    return Inertia::render('Welcome');
})->name('home');
