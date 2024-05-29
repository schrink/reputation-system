<?php

use App\Http\Controllers\FaucetController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\ToolsController;

Route::get('/', function () {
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
});


Route::get('/documentation/{slug?}', [DocumentationController::class, 'show'])->name('docs.show');
Route::get('/tools', [ToolsController::class, 'show'])->name('tools.show');

