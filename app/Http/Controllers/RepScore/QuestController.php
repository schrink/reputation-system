<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestResource;
use App\Models\Quest;
use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use App\Models\QuestStep;
use App\Models\QuestStepCompletion;
use App\Models\QuestUserCompletion;
use App\Models\SocialAccount;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use App\Services\LocalReputationScoreService;
use Illuminate\Support\Facades\Cache;
use App\Models\PointsByFilterEntry;

class QuestController extends Controller
{
    // WEB Methods
    /* $quests = Quest::whereDoesntHave('userCompletions', function ($query) use ($user) {
     $query->where('user_id', $user->id)
         ->where('completed', true);
 })
     ->orWhereHas('userCompletions', function ($query) use ($user) {
         $query->where('user_id', $user->id)
             ->where('completed', true)
             ->where('completed_at', '>=', Carbon::now()->subHour());
     })
     ->with([
         'steps' => function ($query) {
             $query->orderBy('sort_order', 'asc');
         },
         'steps.stepCompletions' => function ($query) use ($user) {
             $query->where('user_id', $user->id);
         },
         'questActivities.reputationScoreCategory',
     ])
     ->get();*/
    public function index($id = null)
    {
        $user = Auth::user();


        $quests = Quest::with([
            'steps' => function ($query) {
                $query->orderBy('sort_order', 'asc');
            },
            'steps.stepCompletions' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            },
            'questActivities.reputationScoreCategory',
        ])
            ->withCount(['userCompletions as is_completed' => function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->where('completed', true)
                    ->whereNull('revoked_at'); // Exclude revoked completions
            }])
            ->orderBy('is_completed')
            ->get();


        // Razdvajanje na otključane i zaključane
        [$unlocked, $locked] = $quests->partition(function ($quest) use ($user) {
            return $quest->canBeUnlockedBy($user);
        });

        $formattedUnlockedQuests = QuestResource::collection($unlocked)->toArray(request());

        $formattedLockedQuests = QuestResource::collection($locked)->toArray(request());


        $openQuest = null;
        if ($id !== null) {
            $quest = $quests->where('id', $id)->first();
            if ($quest) {
                $openQuest = (new QuestResource($quest))->toArray(request());
            }
        }

        return Inertia::render('RepScore/Quests', [
            'title' => 'Quests',
            'quests' => $formattedUnlockedQuests,
            'lockedQuests' => $formattedLockedQuests,
            'openQuest' => $openQuest,
        ]);
    }

    public function preview(Quest $quest)
    {

        // Ensure all necessary relationships are loaded
        $quest->load([
            'steps' => function ($query) {
                $query->orderBy('sort_order', 'asc');
            },
            'steps.stepCompletions' => function ($query) {
                $query->where('user_id', Auth::id());
            },
            'questActivities.reputationScoreCategory',
            'questLabels',
        ]);

        return Inertia::render('RepScore/QuestPreview', [
            'quest' => (new QuestResource($quest))->toArray(request()), // Convert to array
            'isPreview' => true,
        ]);
    }

    public function socialLogin(Request $request)
    {
        $this->validatePreviewMode($request);

        $request->validate([
            'step_id' => 'required|integer',
            'user' => 'required|array',
            'show_on_profile_name' => 'required|boolean',
            'network' => 'required|string',
        ]);

        $this->ensureQuestIsAvailableForStep($request->input('step_id'));

        $userId = Auth::id();
        $stepId = $request->input('step_id');
        $socialUser = $request->input('user');

        $socialAccount = SocialAccount::updateOrCreate(
            [
                'user_id' => $userId,
                'provider' => $request->input('network'),
                'provider_id' => $socialUser['id'],
            ],
            [
                'show_on_profile' => $request->input('show_on_profile_name') ? 'yes' : 'no',
                'access_token' => $socialUser['auth_date'] ?? null,
                'refresh_token' => null,
            ]
        );

        $stepCompletion = QuestStepCompletion::firstOrCreate(
            [
                'quest_step_id' => $stepId,
                'user_id' => $userId,
            ],
            [
                'status' => 'completed',
            ]
        );

        $stepCompletion->save();

        $this->checkIfQuestCompleted($stepId, $userId);

        return redirect()->back()->with('status', $stepCompletion->status);
    }


    // API Methods
    public function checkAnswer(Request $request)
    {
        $this->validatePreviewMode($request);

        $request->validate([
            'step_id' => 'required|integer',
            'answers' => 'required|array',
            'answers.*' => 'string',
        ]);

        $this->ensureQuestIsAvailableForStep($request->input('step_id'));

        $step = QuestStep::findOrFail($request->input('step_id'));
        $correctAnswers = $this->getCorrectAnswers($step);
        $submittedAnswers = array_combine(array_keys($correctAnswers), $request->input('answers'));

        $allCorrect = $this->areAnswersCorrect($correctAnswers, $submittedAnswers);
        $stepCompletion = $this->findOrCreateStepCompletion($request->input('step_id'));

        if ($this->isLocked($stepCompletion)) {
            return response()->json([
                'is_correct' => false,
                'message' => 'Quiz is locked for 24 hours.',
            ]);
        }

        if ($allCorrect) {
            $this->completeStep($stepCompletion, $submittedAnswers);

            $this->checkIfQuestCompleted($step->id, Auth::id());
            return response()->json([
                'is_correct' => true,
                'message' => 'All answers are correct, and the step is marked as completed.',
            ]);
        } else {
            $this->lockStep($stepCompletion, $submittedAnswers);
            // Check if the quest is completed
            $this->checkIfQuestCompleted($request->input('step_id'), Auth::id());

            return response()->json([
                'is_correct' => false,
                'message' => 'One or more answers are incorrect. Quiz locked for 24 hours.',
            ]);
        }
    }

    public function inputData(Request $request)
    {
        $this->validatePreviewMode($request);

        $request->validate([
            'step_id' => 'required|integer',
            'inputs' => 'required|array',
        ]);

        $this->ensureQuestIsAvailableForStep($request->input('step_id'));

        $userId = Auth::id();
        $step = QuestStep::findOrFail($request->input('step_id'));
        $stepCompletion = $this->findOrCreateStepCompletion($request->input('step_id'));

        // Update the stepCompletion status based on the result
        if ($step->validation_type === 'manual') {
            $stepCompletion->status = 'pending';
        } else {
            // Call the external method to handle verification
            $result = $this->handleVerification($request);
            $stepCompletion->status = $result ? 'completed' : 'not_started'; //TODO: Promeni na rejected ili nesto slicno
        }

        $inputs = $request->input('inputs');
        if (isset($inputs['password'])) {
            $inputs['password'] = Hash::make($inputs['password']);
        }

        $stepCompletion->proofs = $inputs;
        $stepCompletion->save();

        // Check if the quest is completed
        $this->checkIfQuestCompleted($request->input('step_id'), $userId);

        return response()->json([
            'status' => $stepCompletion->status,
            'message' => 'Step status updated based on verification result.',
        ]);
    }

    private function handleVerification(Request $request)
    {
        $scriptPath = $request->input('script_path');
        $inputs = $request->input('inputs');

        if ($scriptPath == 'developer_portal_account') {
            // Internal check for developer portal account
            $user = User::where('email', $inputs['email'])->first();
            return $user && Hash::check($inputs['password'], $user->password);
        }

        // Special handling for tweet verification
        if ($scriptPath == 'tweet_verification' && isset($inputs['tweet_url'])) {
            return $this->handleTweetVerification($inputs);
        }

        // For other cases, perform the external API request
        $scriptApiUrl = config('services.verification.base_url');
        try {
            $response = Http::post("{$scriptApiUrl}/api/{$scriptPath}", [
                'user_id' => Auth::id(),
                'step_id' => $request->input('step_id'),
                'inputs' => $inputs,
            ]);

            return $response->successful() && $response->json('result') === true;
        } catch (\Exception $e) {
            Log::error('Failed to communicate with the script API', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private function handleTweetVerification(array $inputs)
    {
        $tweetUrl = $inputs['tweet_url'] ?? '';
        $prompt = $inputs['prompt'] ?? 'Please verify that the following tweet is a meme about ApexFusion';

        if (!$tweetUrl || !preg_match('/status\/(\d+)/', $tweetUrl, $matches)) {
            Log::warning('Invalid tweet URL in handleTweetVerification', ['url' => $tweetUrl]);
            return false;
        }

        $tweetId = $matches[1];
        $tweet = \App\Models\Tweet::where('tweet_id', $tweetId)->first();

        if (!$tweet || !$tweet->content) {
            Log::warning('Tweet not found in database for verification', ['tweet_id' => $tweetId]);
            return false;
        }

        $scriptApiUrl = config('services.verification.base_url');
        
        // Check if tweet has media for combined analysis (image + text)
        if ($tweet->media) {
            $media = is_array($tweet->media) ? $tweet->media : json_decode($tweet->media, true);
            if ($media && is_array($media) && !empty($media)) {
                // Find first image for combined analysis
                foreach ($media as $mediaItem) {
                    if (($mediaItem['type'] ?? '') === 'photo' && !empty($mediaItem['url'])) {
                        return $this->performCombinedVerification($tweet, $prompt, $mediaItem['url'], $scriptApiUrl);
                    }
                }
            }
        }

        // No media - use text-only analysis
        return $this->performTextOnlyVerification($tweet, $prompt, $scriptApiUrl);
    }

    private function performCombinedVerification($tweet, $prompt, $imageUrl, $scriptApiUrl)
    {
        $imageResult = null;
        $textResult = null;

        Log::info('QuestController: Performing combined analysis (image + text)', [
            'tweet_id' => $tweet->tweet_id,
            'image_url' => $imageUrl
        ]);

        // 1. Image Analysis
        try {
            $imageParams = [
                'question' => $prompt,
                'imageUrl' => $imageUrl
            ];
            
            $imageResponse = Http::post("{$scriptApiUrl}/api/scripts/OpenAIImageQueryScript", $imageParams);
            
            if ($imageResponse->successful()) {
                $imageResult = $imageResponse->json();
                Log::info('QuestController: Image analysis result', [
                    'tweet_id' => $tweet->tweet_id,
                    'result' => $imageResult
                ]);
            }
        } catch (\Exception $e) {
            Log::error('QuestController: Image analysis failed', [
                'tweet_id' => $tweet->tweet_id,
                'error' => $e->getMessage()
            ]);
        }

        // 2. Text Analysis
        try {
            $textParams = [
                'question' => $prompt,
                'text' => $tweet->content
            ];
            
            $textResponse = Http::post("{$scriptApiUrl}/api/scripts/OpenAIQueryScript", $textParams);
            
            if ($textResponse->successful()) {
                $textResult = $textResponse->json();
                Log::info('QuestController: Text analysis result', [
                    'tweet_id' => $tweet->tweet_id,
                    'result' => $textResult
                ]);
            }
        } catch (\Exception $e) {
            Log::error('QuestController: Text analysis failed', [
                'tweet_id' => $tweet->tweet_id,
                'error' => $e->getMessage()
            ]);
        }

        // 3. Combined Decision (OR logic)
        $imageSuccess = $imageResult && ($imageResult['result'] === 'success' || $imageResult['result'] === true);
        $textSuccess = $textResult && ($textResult['result'] === 'success' || $textResult['result'] === true);
        $combinedSuccess = $imageSuccess || $textSuccess;

        // Log combined decision
        Log::info('QuestController: Combined analysis decision', [
            'tweet_id' => $tweet->tweet_id,
            'image_success' => $imageSuccess,
            'text_success' => $textSuccess,
            'combined_success' => $combinedSuccess,
            'image_message' => $imageResult['message'] ?? null,
            'text_message' => $textResult['message'] ?? null
        ]);

        return $combinedSuccess;
    }

    private function performTextOnlyVerification($tweet, $prompt, $scriptApiUrl)
    {
        $params = [
            'text' => $tweet->content,
            'question' => $prompt
        ];
        
        try {
            Log::info('QuestController: Using text-only analysis (no media)', [
                'tweet_id' => $tweet->tweet_id
            ]);
            
            $response = Http::post("{$scriptApiUrl}/api/scripts/OpenAIQueryScript", $params);
            return $response->successful() && $response->json('result') === 'success';
        } catch (\Exception $e) {
            Log::error('QuestController: Text analysis failed', [
                'tweet_id' => $tweet->tweet_id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    public function videoWatched(Request $request)
    {
        $this->validatePreviewMode($request);

        $request->validate([
            'step_id' => 'required|integer',
        ]);

        $this->ensureQuestIsAvailableForStep($request->input('step_id'));

        $stepCompletion = $this->findOrCreateStepCompletion($request->input('step_id'));
        $stepCompletion->status = 'completed';
        $stepCompletion->save();

        // Check if the quest is completed
        $this->checkIfQuestCompleted($request->input('step_id'), Auth::id());

        return response()->json([
            'status' => $stepCompletion->status,
            'message' => 'Video watched, step status updated.',
        ]);
    }


    public function displayText(Request $request)
    {
        $this->validatePreviewMode($request);

        $request->validate([
            'step_id' => 'required|integer',
        ]);

        $this->ensureQuestIsAvailableForStep($request->input('step_id'));

        $stepCompletion = $this->findOrCreateStepCompletion($request->input('step_id'));
        $stepCompletion->status = 'completed';
        $stepCompletion->save();

        // Check if the quest is completed
        $this->checkIfQuestCompleted($request->input('step_id'), Auth::id());

        return response()->json([
            'status' => $stepCompletion->status,
            'message' => 'Step status updated.',
        ]);
    }


    public function executeAction(Request $request)
    {
        $this->validatePreviewMode($request);

        $request->validate([
            'step_id' => 'required|integer',
            'script_path' => 'required|string',
        ]);

        Log::info('Request validated', ['step_id' => $request->input('step_id'), 'script_path' => $request->input('script_path')]);
        $user = Auth::user();
        $stepId = $request->input('step_id');
        $scriptPath = $request->input('script_path');
        $scriptApiUrl = config('services.verification.base_url');
        Log::info('Script API URL', ['url' => $scriptApiUrl]);

        $this->ensureQuestIsAvailableForStep($stepId);

        $step = QuestStep::findOrFail($stepId);

        $params = [];
        $this->extractParameters($step->script_params, $params);

        if ($scriptPath === 'TelegramGroupVerification') {
            $this->handleTelegramVerification($params);
        } elseif ($scriptPath === 'streak_verification') {
            $result = $this->handleStreakVerification($params);
            if ($result) {
                return $this->updateStepCompletion($stepId, $user, 'completed', 'Verified.');
            }
        } elseif ($scriptPath === 'referral_verification') {
            $result = $this->handleReferralVerification($params, $stepId, $user);
            if ($result) {
                return $this->updateStepCompletion($stepId, $user, 'completed', 'Verified.');
            }
        }
        // Handle API verification for other script paths
        return $this->handleApiVerification($scriptApiUrl, $scriptPath, $params, $stepId, $user);

    }

    private function handleTelegramVerification(&$params)
    {
        $account = SocialAccount::where('user_id', Auth::id())
            ->where('provider', 'telegram')
            ->firstOrFail();

        $params['botToken'] = env('TELEGRAM_TOKEN');
        $params['userId'] = $account->provider_id;

        Log::info('Telegram verification parameters', $params);
    }

    private function handleStreakVerification($params)
    {
        $user = Auth::user();
        $streak_no = (int)$params['streak_number'];

        if ($user->login_streak >= $streak_no) {
            return true;
        }

        return false;
    }

    private function handleReferralVerification($params, $stepId, $user)
    {
        $refCount = $user->referrals->count();

        if ($refCount >= $params['referrals_number']) {
            return $this->updateStepCompletion($stepId, $user, 'completed', 'Verified.');
        }

        return $this->updateStepCompletion($stepId, $user, 'not_started', 'Rejected.');
    }

    private function handleApiVerification($scriptApiUrl, $scriptPath, $params, $stepId, $user)
    {
        try {
            Log::info('Making POST request to verification API', [
                'url' => "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                'params' => $params,
            ]);

            $response = Http::post("{$scriptApiUrl}/api/scripts/{$scriptPath}", $params);

            Log::info('API response received', ['response' => $response->json()]);

            // Special case: Telegram flow already updates DB and proofs via TelegramApiVerifier -> QuestStateMachine
            if ($scriptPath === 'TelegramGroupVerification') {
                if ($response->successful() && $response->json('success') === true) {
                    return response()->json([
                        'status' => 'completed',
                        'message' => $response->json('message') ?? 'Verified.'
                    ]);
                }
                return response()->json([
                    'status' => 'not_started',
                    'message' => $response->json('message') ?? 'Rejected.'
                ]);
            }

            if ($response->successful() && $response->json('success') === true) {
                return $this->updateStepCompletion($stepId, $user, 'completed', 'Verified.');
            }

            return $this->updateStepCompletion($stepId, $user, 'not_started', 'Rejected.');
        } catch (\Exception $e) {
            Log::error('Exception during API request', ['error' => $e->getMessage()]);
            return redirect()->back()->withErrors('An error occurred while verifying the action.');
        }
    }

    private function updateStepCompletion($stepId, $user, $status, $message)
    {
        $stepCompletion = QuestStepCompletion::updateOrCreate(
            [
                'quest_step_id' => $stepId,
                'user_id' => $user->id,
            ],
            [
                'status' => $status,
                'completed_at' => $status === 'completed' ? now() : null,
            ]
        );

        Log::info("Step marked as {$status}", ['stepCompletion' => $stepCompletion]);

        if ($status === 'completed') {
            $this->checkIfQuestCompleted($stepId, $user->id);
        }

        return response()->json([
            'status' => $stepCompletion->status,
            'message' => $message,
        ]);
    }

    private function extractParameters(array $data, &$params)
    {
        // Check if 'attributes' and 'parameters' keys exist in the current level
        if (isset($data['attributes']['parameters'])) {
            foreach ($data['attributes']['parameters'] as $parameter) {
                // Extract the key and value from each parameter
                if (isset($parameter['attributes']['key']) && isset($parameter['attributes']['value'])) {
                    $params[$parameter['attributes']['key']] = $parameter['attributes']['value'];
                }
            }
        }

        // Recursively check nested arrays for further parameters
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $this->extractParameters($value, $params);
            }
        }
    }

    public function connectWallet(Request $request)
    {
        $this->validatePreviewMode($request);

        $request->validate([
            'script_path' => 'required|string',
            'step_id' => 'required|integer',
            'wallet_address' => 'required|string',
        ]);

        $this->ensureQuestIsAvailableForStep($request->input('step_id'));

        $stepCompletion = $this->findOrCreateStepCompletion($request->input('step_id'));
        $stepCompletion->proofs = ['wallet_address' => $request->input('wallet_address')];
        $stepCompletion->status = 'completed';
        $stepCompletion->save();

        // Check if the quest is completed
        $this->checkIfQuestCompleted($request->input('step_id'), Auth::id());

        return response()->json([
            'status' => $stepCompletion->status,
            'message' => 'Wallet connected, step status updated.',
        ]);
    }

    private function findOrCreateStepCompletion($stepId)
    {
        return QuestStepCompletion::firstOrCreate(
            ['quest_step_id' => $stepId, 'user_id' => Auth::id()],
            ['status' => 'not_started']
        );
    }

    private function validatePreviewMode(Request $request)
    {
        $referer = $request->headers->get('referer');

        if (str_contains($referer, 'preview')) {
            abort(403, 'Preview mode active. Data will not be saved.');
        }
    }

    private function ensureQuestIsAvailableForStep($stepId): void
    {
        $step = QuestStep::with('quest')->findOrFail($stepId);
        $quest = $step->quest;
        if (!$quest) {
            abort(404, 'Quest not found for this step.');
        }

        // Block interactions for draft quests
        if ($quest->status === 'draft') {
            abort(403, 'Quest is not published.');
        }

        // Block interactions for expired quests
        if ($quest->expiry_date && $quest->expiry_date->isPast()) {
            abort(403, 'Quest has expired.');
        }
    }

    private function areAnswersCorrect($correctAnswers, $submittedAnswers)
    {
        foreach ($correctAnswers as $questionKey => $correctAnswerKey) {
            if (!isset($submittedAnswers[$questionKey]) || $submittedAnswers[$questionKey] !== $correctAnswerKey) {
                return false;
            }
        }
        return true;
    }

    private function isLocked($stepCompletion)
    {
        return $stepCompletion->locked_at && $stepCompletion->locked_at->addHours(24) > now();
    }

    private function completeStep($stepCompletion, $submittedAnswers)
    {
        $stepCompletion->status = 'completed';
        $stepCompletion->proofs = $submittedAnswers;
        $stepCompletion->locked_at = null;
        $stepCompletion->save();
    }

    private function lockStep($stepCompletion, $submittedAnswers)
    {
//        $stepCompletion->status = 'locked'; //there is no locked status? do we need it?
        $stepCompletion->proofs = $submittedAnswers;
        $stepCompletion->locked_at = now();
        $stepCompletion->save();
    }

    private function getCorrectAnswers($step)
    {
        $correctAnswers = [];
        foreach ($step->script_params as $param) {
            if ($param['layout'] === 'quiz' && isset($param['attributes']['questions'])) {
                foreach ($param['attributes']['questions'] as $question) {
                    foreach ($question['attributes']['answers'] as $answer) {
                        if (isset($answer['attributes']['is_correct']) && $answer['attributes']['is_correct']) {
                            $correctAnswers[$question['key']] = $answer['key'];
                        }
                    }
                }
            }
        }
        return $correctAnswers;
    }

    public function checkIfQuestCompleted($questStepId, $userId)
    {
        $questStep = QuestStep::find($questStepId);
        $quest = $questStep->quest;

        $totalSteps = $quest->steps()->count();
        $completedSteps = $quest->steps()->whereHas('stepCompletions', function ($query) use ($userId) {
            $query->where('user_id', $userId)->where('status', 'completed');
        })->count();

        if ($totalSteps === $completedSteps) {
            $userCompletion = QuestUserCompletion::firstOrCreate(
                ['quest_id' => $quest->id, 'user_id' => $userId],
                ['completed' => true, 'completed_at' => now(), 'scores' => json_encode([])]
            );

            $stepCompletions = QuestStepCompletion::where('user_id', $userId)
                ->whereIn('quest_step_id', $quest->steps->pluck('id'))
                ->get();

            foreach ($stepCompletions as $stepCompletion) {
                $stepCompletion->quest_completion_id = $userCompletion->id;
                $stepCompletion->save();
            }

            $walletAddress = User::find($userId)->wallet_address;

            $logEntries = [];
            $activityScores = [];

            // Use DB transaction to prevent race conditions
            DB::transaction(function() use ($quest, $userId, &$logEntries, &$activityScores) {
                foreach ($quest->questActivities as $activity) {
                    $currentPoints = (int)($activity->pivot->weight ?? 0);

                    // Get latest total_points instead of summing points to avoid race conditions
                    $latestTotalPoints = QuestActivityLog::where('user_id', $userId)
                        ->where('activity_id', $activity->id)
                        ->max('total_points') ?? 0;

                    // Total points for this activity
                    $totalPoints = $latestTotalPoints + $currentPoints;

                    $calculatedScore = 1 + (9 * pow($totalPoints, 4)) / (pow($totalPoints, 4) + 10000 * pow($totalPoints, 3) + 100 * pow($totalPoints, 2));
                    $weightedScore = round($calculatedScore * $activity->weight, 8);

                    $logEntries[] = [
                        'user_id' => $userId,
                        'quest_id' => $quest->id,
                        'reputation_score_category_id' => $activity->reputation_score_category_id,
                        'activity_id' => $activity->id,
                        'weight' => $activity->weight,
                        'points' => $currentPoints,
                        'total_points' => $totalPoints,
                        'score' => round($calculatedScore, 8),
                        'weighted_score' => $weightedScore,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    $activityScores[] = [
                        'activity_id' => $activity->id,
                        'points' => $currentPoints,
                    ];
                }

                QuestActivityLog::insert($logEntries);
                
                // DODATI: Update points_by_filter_entries
                PointsByFilterEntry::updateFromLogEntries($logEntries);
            });

            $userCompletion->scores = json_encode($activityScores);
            $userCompletion->save();

            // Invalidate the dashboard cache for this user
            $dashboardCacheKey = "dashboard_data_user_{$userId}";
            Cache::forget($dashboardCacheKey);
            Log::info("Dashboard cache cleared for user {$userId}", ['key' => $dashboardCacheKey]);

            // Keep DB total_score in sync with locally computed values
            app(LocalReputationScoreService::class)->refreshAndPersistUserTotalScore($userId);

            // Ensure DB total_score stays in sync with locally computed scores used by Dashboard
            app(LocalReputationScoreService::class)->refreshAndPersistUserTotalScore($userId);

            $apiData = array_map(function ($entry) use ($walletAddress) {
                return [
                    'walletAddress' => $walletAddress,
                    'activityId' => QuestActivity::find($entry['activity_id'])->identifier,
                    'score' => $entry['score'],
                ];
            }, $logEntries);

            try {
                $response = Http::withHeaders([
                    'X-API-KEY' => env('MVPW_API_KEY'),
                    'Content-Type' => 'application/json',
                ])->post(config('services.mvp.base_url') . '/score', ['scores' => $apiData]);

                if ($response->successful()) {
                    QuestActivityLog::where('user_id', $userId)
                        ->where('quest_id', $quest->id)
                        ->whereNull('sent_to_api_at')
                        ->update(['sent_to_api_at' => now()]);

                    $user = User::find($userId);
                    $user->getReputationScores(true); // Refresh scores from cache
                    // Log::info('Successfully posted score to MVP API', ['data' => $apiData]);
                } else {
                    $userCompletion->completed = false;
                    $userCompletion->save();
                    Log::error('Failed to post score to MVP API', ['response' => $response->body()]);
                }
            } catch (\Exception $e) {
                $userCompletion->completed = false;
                $userCompletion->save();
                Log::error('Error posting score to MVP API', ['error' => $e->getMessage()]);
            }
        }
    }

    public function submitAppeal(Request $request, $stepId)
    {
        $completion = QuestStepCompletion::where('quest_step_id', $stepId)
            ->where('user_id', Auth::id())
            ->where('status', 'rejected')
            ->firstOrFail();

        // Get existing proofs or initialize empty array
        $proofs = $completion->proofs ?? [];

        // Add appeal data to proofs
        $proofs['appeal'] = [
            'text' => $request->input('proofs.appeal_text'),
            'date' => $request->input('proofs.appeal_date'),
            'status' => 'pending',
        ];

        // Update the completion record
        $completion->update([
            'proofs' => $proofs,
            'has_appeal' => true,
        ]);

        return response()->json([
            'message' => 'Appeal submitted successfully',
            'status' => 'success'
        ]);
    }

    /**
     * Handles the submission of points for a specific quest by an external system.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int|string  $questId The ID or unique identifier of the quest.
     * @return \Illuminate\Http\JsonResponse
     */
    public function submitExternalPoints(Request $request, $questId)
    {
        $validated = $request->validate([
            'user_identifier' => 'required|integer|exists:users,id', // User ID
            'activity_identifier' => 'required|string|exists:quest_activities,identifier', // Identifier for QuestActivity
            'points' => 'required|integer|min:0',
        ]);

        Log::info('External points submission attempt via route parameter questId: ' . $questId, [
            'user_id' => $validated['user_identifier'],
            'activity_identifier' => $validated['activity_identifier'],
            'points' => $validated['points'],
            'request_data' => $request->all()
        ]);

        $user = User::find($validated['user_identifier']);
        // Validacija `exists:users,id` bi trebalo da osigura da korisnik postoji, ali dupla provera ne škodi.
        if (!$user) {
            Log::warning('External points submission: User not found', ['user_id' => $validated['user_identifier']]);
            return response()->json(['message' => 'User not found.'], 404);
        }

        $activity = QuestActivity::where('identifier', $validated['activity_identifier'])->first();
        // Validacija `exists:quest_activities,identifier` bi trebalo da osigura da aktivnost postoji.
        if (!$activity) {
            Log::warning('External points submission: Activity not found', ['activity_identifier' => $validated['activity_identifier']]);
            return response()->json(['message' => 'Activity not found.'], 404);
        }

        try {
            $currentPoints = (int)$validated['points'];

            // Sum of previous activity points for this user and activity
            $previousPoints = QuestActivityLog::where('user_id', $user->id)
                ->where('activity_id', $activity->id)
                ->sum('points');

            $totalPoints = $previousPoints + $currentPoints;

            // Score calculation formula (from checkIfQuestCompleted)
            // Handle potential division by zero if totalPoints is 0, though formula structure makes it less likely for the denominator to be 0 if totalPoints > 0
            $denominator = pow($totalPoints, 4) + (10000 * pow($totalPoints, 3)) + (100 * pow($totalPoints, 2));
            if ($totalPoints == 0 || $denominator == 0) { // Check if totalPoints is 0, or if denominator would be 0 (less likely for positive totalPoints)
                 $calculatedScore = 0; // Or 1, depending on desired base score for 0 points
            } else {
                 $calculatedScore = 1 + (9 * pow($totalPoints, 4)) / $denominator;
            }
            $calculatedScore = round($calculatedScore, 8);
            $weightedScore = round($calculatedScore * $activity->weight, 8);

            $newLogEntry = QuestActivityLog::create([
                'user_id' => $user->id,
                'quest_id' => null, // As per requirement
                'reputation_score_category_id' => $activity->reputation_score_category_id,
                'activity_id' => $activity->id,
                'weight' => $activity->weight,
                'points' => $currentPoints,
                'total_points' => $totalPoints,
                'score' => $calculatedScore,
                'weighted_score' => $weightedScore,
                'source' => 'universe',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // DODATI: Update points_by_filter_entries
            PointsByFilterEntry::updateFromLogEntries([
                [
                    'user_id' => $user->id,
                    'activity_id' => $activity->id,
                    'reputation_score_category_id' => $activity->reputation_score_category_id,
                    'points' => $currentPoints,
                    'created_at' => now()->toDateTimeString()
                ]
            ]);

            Log::info('External points processed, QuestActivityLog created', [
                'log_id' => $newLogEntry->id,
                'user_id' => $user->id,
                'activity_id' => $activity->id,
                'calculated_score' => $calculatedScore
            ]);

            // Send to MVP API
            if (empty($user->wallet_address)) {
                Log::warning('MVP API Send: User wallet_address is missing. Skipping API call.', ['user_id' => $user->id, 'log_id' => $newLogEntry->id]);
            } else {
                $apiData = [
                    [
                        'walletAddress' => $user->wallet_address,
                        'activityId' => $activity->identifier,
                        'score' => $calculatedScore,
                    ]
                ];

                $response = Http::withHeaders([
                    'X-API-KEY' => env('MVPW_API_KEY'),
                    'Content-Type' => 'application/json',
                ])->post(config('services.mvp.base_url') . '/score', ['scores' => $apiData]);

                if ($response->successful()) {
                    $newLogEntry->sent_to_api_at = now();
                    $newLogEntry->save();
                    // Log::info('Successfully posted score to MVP API for external submission', ['log_id' => $newLogEntry->id, 'data' => $apiData]);
                    $user->getReputationScores(true); // Refresh scores from cache
                } else {
                    Log::error('Failed to post score to MVP API for external submission', ['log_id' => $newLogEntry->id, 'response_status' => $response->status(), 'response_body' => $response->body()]);
                }
            }

            return response()->json([
                'message' => 'Points processed and activity logged successfully.',
                'log_id' => $newLogEntry->id,
                'user_id' => $user->id,
                'activity_identifier' => $activity->identifier,
                'points_awarded' => $currentPoints,
                'calculated_score' => $calculatedScore
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation error during external points submission', ['errors' => $e->errors()]);
            return response()->json(['message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Error during external points submission', [
                'user_id' => $validated['user_identifier'] ?? null,
                'activity_identifier' => $validated['activity_identifier'] ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['message' => 'An error occurred while processing points.'], 500);
        }
    }
}
