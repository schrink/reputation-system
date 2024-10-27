<?php

use App\Http\Controllers\BadgeElementController;
use App\Http\Controllers\BridgeController;
use App\Http\Controllers\FaucetController;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\QuestController;
use App\Http\Controllers\RepScore\IdentityController;
use App\Http\Controllers\RepScoreController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/faucet', [FaucetController::class, 'requestTokensApi']);

Route::get('/txStatus/primeToNexus/{transactionHash}', [BridgeController::class, 'getTransactionStatus']);
Route::get('/txStatus/nexusToPrime/{transactionHash}', [BridgeController::class, 'getTransactionStatus']);
Route::get('/bridge/transactions', [BridgeController::class, 'getTransactions']);
Route::get('/badge-elements', [BadgeElementController::class, 'getBadgeElements']);


Route::domain('rep.apex-faucet.test')->middleware(['auth:sanctum'])->group(function () {
    Route::post('/quests/check-answer', [QuestController::class, 'checkAnswer']);
    Route::post('/identity/register-profile', [IdentityController::class, 'registerProfile']);
    Route::post('/identity/update-user', [IdentityController::class, 'updateUser']);
});

Route::get('documentation/search',[DocumentationController::class,'search']);

Route::post('/faucet/nexus', [FaucetController::class, 'requestNexusTokensApi']);
