<?php

use App\Http\Controllers\BadgeElementController;
use App\Http\Controllers\BridgeController;
use App\Http\Controllers\FaucetController;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\RepScore\AFNSController;
use App\Http\Controllers\RepScore\FAQController;
use App\Http\Controllers\RepScore\NotificationsController;
use App\Http\Controllers\RepScore\QuestController;
use App\Http\Controllers\RepScore\IdentityController;
use App\Http\Controllers\RepScore\UserFollowController;
use App\Http\Controllers\RepScore\VerificationController;
use App\Http\Controllers\RepScoreController;
use App\Http\Controllers\RepScore\QuestViewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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

    Route::post('/quests/verify', [VerificationController::class, 'handle']);
    Route::post('/quests/steps/{step}/appeal', [QuestController::class, 'submitAppeal']);

    Route::post('/quests/connect-wallet', [QuestController::class, 'connectWallet']);
    Route::post('/quests/connect-eternl-wallet', [QuestController::class, 'connectEternlWallet']);

    Route::post('/identity/verify-and-deploy', [IdentityController::class, 'verifyAndDeployContract']);
    Route::post('/identity/register-profile', [IdentityController::class, 'registerProfile']);
    Route::post('/identity/update-user', [IdentityController::class, 'updateUser']);
    Route::post('/users/{user}/follow', [UserFollowController::class, 'toggleFollow'])->name('users.follow');


    Route::get('/notifications', [NotificationsController::class, 'fetchNotifications']);
    Route::post('/notifications/mark-as-read', [NotificationsController::class, 'markAsRead']);
    Route::post('/notifications/mark-all-as-read', [NotificationsController::class, 'markAllAsRead']);

    Route::post('/rep-score/claim-streak', [QuestViewController::class, 'claimStreak'])
         ->name('rep.claim-streak');
});

/* Route::domain(env('REP_DOMAIN'))->group(function () {
    Route::get('/faq', [FAQController::class, 'index']);
}); */

Route::get('documentation/search', [DocumentationController::class, 'search']);

Route::post('/faucet/nexus', [FaucetController::class, 'requestNexusTokensApi']);
