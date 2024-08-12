<?php

use App\Http\Controllers\FaucetController;
use App\Http\Controllers\SpoController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\ToolsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DownloadController;

Route::get('/', function () {
   // dispatch(new \App\Jobs\SendNexusBridgeTransaction("0x0"));
    return Inertia::render('Welcome');
})->name('home');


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

// todo af - update this method
Route::put('/user/testnet-ticker',[UserController::class, 'updateTestnetTicker'])->name('user.testnet-ticker.update');


// download

// Files:
// - prime-public-testnet-tools-v4-beta-0.tar.gz
Route::get('/download/{filename}', [DownloadController::class, 'download'])->name('download.image');
