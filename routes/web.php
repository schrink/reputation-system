<?php

use App\Http\Controllers\FaucetController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});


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
