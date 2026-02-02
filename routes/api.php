<?php

use App\Http\Controllers\AI\AIQuestController;
use App\Http\Controllers\BadgeElementController;
use App\Http\Controllers\BridgeController;
use App\Http\Controllers\DeveloperPortalApiController;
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
use App\Http\Controllers\SpaceMessageController;
use App\Http\Controllers\RepScore\QuestViewController;
use App\Http\Controllers\AI\QuestExamplesController;
use App\Http\Controllers\RepScore\EventVoucherController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\RepScore\ProfileController;
use CodeZero\StageFront\Middleware\DisableLaravelDebugbar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:api');

Route::post('/faucet', [FaucetController::class, 'requestTokensApi'])->middleware('throttle:3,1');

Route::get('/txStatus/primeToNexus/{transactionHash}', [BridgeController::class, 'getTransactionStatus']);
Route::get('/txStatus/nexusToPrime/{transactionHash}', [BridgeController::class, 'getTransactionStatus']);
Route::get('/bridge/transactions', [BridgeController::class, 'getTransactions']);
Route::get('/badge-elements', [BadgeElementController::class, 'getBadgeElements']);
Route::get('/epoch-info', [SpaceMessageController::class, 'getEpochInfo']);


Route::domain(env('REP_DOMAIN'))->middleware(['auth:sanctum'])->group(function () {

    Route::get('/check-domain-availability', [AFNSController::class, 'checkNameAvailability']);

    // Space Messages
    Route::get('/space-messages', [SpaceMessageController::class, 'getMessages']);
    Route::post('/space-messages', [SpaceMessageController::class, 'sendMessage']);
    Route::get('/chat-contacts', [SpaceMessageController::class, 'getChatContacts']);
    Route::get('/space-messages/test-hal8', [SpaceMessageController::class, 'testHal8Message']);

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

    Route::get('/rank-info', [ProfileController::class, 'apiGetProfilePageRepdropRankInfo']);
});

// AI API Routes - using Sanctum authentication and requiring the 'manage-quests' ability
Route::domain(env('REP_DOMAIN'))->prefix('ai')->middleware(['auth:api', 'ability:manage-quests'])->group(function () {
    // Quest management
    Route::get('/quest-types', [AIQuestController::class, 'listQuestTypes']);
    Route::post('/quests', [AIQuestController::class, 'createQuest']);
    Route::get('/quests/{id}', [AIQuestController::class, 'getQuest']);
    Route::put('/quests/{id}', [AIQuestController::class, 'updateQuest']);
    Route::post('/quests/{questId}/steps', [AIQuestController::class, 'addQuestStep']);

    // Quest step examples
    Route::get('/examples/categories', [QuestExamplesController::class, 'getAvailableCategories']);
    Route::get('/examples/all', [QuestExamplesController::class, 'getAllExamples']);
    Route::get('/examples/search', [QuestExamplesController::class, 'searchExamples']);
    Route::get('/examples/{category}', [QuestExamplesController::class, 'getExample']);

    // Verification scripts and parameters
    Route::get('/verification-scripts', [AIQuestController::class, 'getVerificationScripts']);
    Route::get('/verification-scripts/{scriptName}', [AIQuestController::class, 'getScriptParameters']);

    // Quest discovery endpoints for avoiding duplication
    Route::get('/all-quests', [AIQuestController::class, 'getAllQuests']);
    Route::get('/quests/{questId}/steps', [AIQuestController::class, 'getQuestSteps']);

    // Test quest or quest step without affecting the database
    Route::post('/test-quest', [AIQuestController::class, 'testQuest']);
});

Route::domain(env('REP_DOMAIN'))
    ->middleware('client')
    ->group(function () {
        Route::post('/quests/{quest}/points',
            [QuestController::class, 'submitExternalPoints'])
            ->name('external.quests.submitPoints');

        Route::post('/verify-tweet',
            [VerificationController::class, 'verifyTweetExternal'])
            ->name('external.tweets.verify');

        Route::get('/system-stats',
            [StatsController::class, 'getSystemStats'])
            ->name('external.system.stats');
    });

Route::domain(env('REP_DOMAIN'))->get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:api', DisableLaravelDebugbar::class]);

/* Route::domain(env('REP_DOMAIN'))->group(function () {
Route::get('/faq', [FAQController::class, 'index']);
}); */

Route::get('documentation/search', [DocumentationController::class, 'search']);

// Developer portal API (db.json-compatible shape for new frontend)
Route::prefix('developer-portal')->group(function () {
    Route::get('/', [DeveloperPortalApiController::class, 'index']);
    Route::get('/build', [DeveloperPortalApiController::class, 'build']);
    Route::get('/posts', [DeveloperPortalApiController::class, 'posts']);
    Route::get('/posts/{id}', [DeveloperPortalApiController::class, 'showPost']);
    Route::get('/learn', [DeveloperPortalApiController::class, 'learn']);
    Route::get('/network', [DeveloperPortalApiController::class, 'network']);
    Route::get('/ecosystem', [DeveloperPortalApiController::class, 'ecosystem']);
});

Route::post('/faucet/nexus', [FaucetController::class, 'requestNexusTokensApi']);

// Event Voucher Email Subscription
Route::domain(env('REP_DOMAIN'))->post('/rep-score/event-voucher/subscribe', [EventVoucherController::class, 'storeEmail']);

