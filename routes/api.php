<?php

use App\Http\Controllers\FaucetController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/faucet', [FaucetController::class, 'requestTokensApi']);
