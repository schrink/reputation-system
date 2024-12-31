<?php

use App\Http\Controllers\BadgeElementController;
use App\Http\Controllers\BridgeController;
use App\Http\Controllers\FaucetController;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\RepScore\AFNSController;
use App\Http\Controllers\RepScore\FAQController;
use App\Http\Controllers\RepScore\QuestController;
use App\Http\Controllers\RepScore\IdentityController;
use App\Http\Controllers\RepScore\UserFollowController;
use App\Http\Controllers\RepScoreController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/faucet', [FaucetController::class, 'requestTokensApi'])->middleware('throttle:3,1');

Route::get('/txStatus/primeToNexus/{transactionHash}', [BridgeController::class, 'getTransactionStatus']);
Route::get('/txStatus/nexusToPrime/{transactionHash}', [BridgeController::class, 'getTransactionStatus']);
Route::get('/bridge/transactions', [BridgeController::class, 'getTransactions']);
Route::get('/badge-elements', [BadgeElementController::class, 'getBadgeElements']);


Route::domain(env('REP_DOMAIN'))->middleware(['auth:sanctum'])->group(function () {
    Route::get('/check-domain-availability', [AFNSController::class, 'checkNameAvailability']);
    Route::post('/quests/check-answer', [QuestController::class, 'checkAnswer']);
    Route::post('/quests/input-data', [QuestController::class, 'inputData']);
    Route::post('/quests/video-watched', [QuestController::class, 'videoWatched']);
    Route::post('/quests/connect-wallet', [QuestController::class, 'connectWallet']);
    Route::post('/quests/connect-eternl-wallet', [QuestController::class, 'connectEternlWallet']);
    Route::post('/quests/execute-action', [QuestController::class, 'executeAction']);
    Route::post('/quests/display-text', [QuestController::class, 'displayText']);
    Route::post('/identity/verify-and-deploy', [IdentityController::class, 'verifyAndDeployContract']);
    Route::post('/identity/register-profile', [IdentityController::class, 'registerProfile']);
    Route::post('/identity/update-user', [IdentityController::class, 'updateUser']);
    Route::post('/users/{user}/follow', [UserFollowController::class, 'toggleFollow'])->name('users.follow');
});

/* Route::domain(env('REP_DOMAIN'))->group(function () {
    Route::get('/faq', [FAQController::class, 'index']);
}); */

Route::get('documentation/search', [DocumentationController::class, 'search']);

//Route::post('/faucet/nexus', [FaucetController::class, 'requestNexusTokensApi']);
