<?php

namespace App\RepScore\Verification\Verifiers;

use App\Models\SocialAccount;
use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\VerificationResult;
use App\Services\QuestStateMachine;
use App\Services\TelegramApiService;
use App\Services\ReputationCalculator;
use App\Models\QuestActivityLog;
use App\Models\PointsByFilterEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TelegramApiVerifier implements Verifier
{
    public function __construct(
        private TelegramApiService $telegramApiService,
        private ReputationCalculator $reputationCalculator
    ) {}

    /**
     * Verifies the Telegram API call step.
     *
     * This verifier:
     * 1. Gets the user's Telegram ID from their social account
     * 2. Calls the TG API to get their points
     * 3. Converts TG points to Rep System points using the formula
     * 4. Marks the step as completed
     *
     * @param int   $stepId The quest step identifier.
     * @param array $inputs The input data (not used for this verifier).
     *
     * @return VerificationResult
     *
     * @throws ValidationException If user doesn't have Telegram account linked.
     */
    public function verify(int $stepId, array $inputs): VerificationResult
    {
        $user = Auth::user();
        $userId = $user->id;

        // Guard: Check if step is already completed to prevent duplicate claims
        $existingCompletion = \App\Models\QuestStepCompletion::where('quest_step_id', $stepId)
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->first();
            
        if ($existingCompletion) {
            Log::info('TelegramApiVerifier: Step already completed, preventing duplicate claim', [
                'step_id' => $stepId,
                'user_id' => $userId,
                'existing_completion_id' => $existingCompletion->id
            ]);
            
            return new VerificationResult(
                success: false,
                status: 'already_completed',
                proof: ['error' => 'Step already completed'],
                message: 'You have already claimed your Telegram Mini App points for this step.'
            );
        }

        // Get user's Telegram account (ignoring global scope to find accounts with show_on_profile = 'no')
        $telegramAccount = SocialAccount::withoutGlobalScopes()
            ->where('user_id', $userId)
            ->where('provider', 'telegram')
            ->first();

        if (!$telegramAccount) {
            $validator = Validator::make([], []);
            $validator->errors()->add('telegram', 'Telegram account not linked');
            throw new ValidationException($validator);
        }

        $tgId = (int) $telegramAccount->provider_id;

        // Get user snapshot from TG API
        $userSnapshot = $this->telegramApiService->getUserSnapshot($tgId);

        if (!$userSnapshot) {
            return new VerificationResult(
                success: false,
                status: 'failed',
                proof: ['error' => 'Failed to fetch user data from Telegram API'],
                message: 'Unable to retrieve your Telegram data. Please try again later.'
            );
        }

        $tgPoints = $userSnapshot['balance'] ?? 0;

        // Check if user has TG points
        if (!$this->telegramApiService->hasTgPoints($tgPoints)) {
            return new VerificationResult(
                success: false,
                status: 'failed',
                proof: ['tg_points' => $tgPoints],
                message: 'You don\'t have any Telegram Mini App points. Complete some activities in the TG app first!'
            );
        }

        // Convert TG points to Rep System points
        $repPoints = $this->telegramApiService->convertTgPointsToRepPoints($tgPoints);

        // Log the converted points immediately to Social Media activity
        $this->logConvertedPoints($userId, $repPoints, $stepId);

        // Use the QuestStateMachine to mark the step as completed
        $questStateMachine = app(QuestStateMachine::class);
        $questStateMachine->moveToState(
            $stepId,
            $userId,
            'completed',
            [
                'tg_points' => $tgPoints,
                'converted_rep_points' => $repPoints,
                'user_snapshot' => $userSnapshot
            ]
        );

        return new VerificationResult(
            success: true,
            status: 'completed',
            proof: [
                'tg_points' => $tgPoints,
                'converted_rep_points' => $repPoints,
                'user_snapshot' => $userSnapshot
            ],
            message: "Successfully converted {$tgPoints} TG points to {$repPoints} Rep System points!"
        );
    }

    /**
     * Logs the converted TG points to the configured activity immediately
     */
    private function logConvertedPoints(int $userId, int $repPoints, int $stepId): void
    {
        try {
            // Get the step and its script_params
            $step = \App\Models\QuestStep::find($stepId);
            $quest = $step->quest;
            
            // Guard: Check if points have already been logged for this step to prevent duplicate claims
            $existingLog = QuestActivityLog::where('user_id', $userId)
                ->where('quest_id', $quest->id)
                ->where('source', 'quest')
                ->whereNull('revoked_at')
                ->first();
                
            if ($existingLog) {
                Log::info('TelegramApiVerifier: Points already logged for this step, preventing duplicate claim', [
                    'user_id' => $userId,
                    'quest_id' => $quest->id,
                    'step_id' => $stepId,
                    'existing_log_id' => $existingLog->id
                ]);
                return;
            }
            
            // Get the TG activity ID from script_params
            $tgActivityId = null;
            
            // Try to get from parameters array first (new format)
            if (isset($step->script_params[0]['attributes']['parameters'])) {
                foreach ($step->script_params[0]['attributes']['parameters'] as $param) {
                    if ($param['attributes']['key'] === 'tg_activity_id') {
                        $tgActivityId = (int) $param['attributes']['value'];
                        break;
                    }
                }
            }
            
            // Fallback to direct attribute (old format)
            if (!$tgActivityId) {
                $tgActivityId = $step->script_params[0]['attributes']['tg_activity_id'] ?? null;
            }
            
            if (!$tgActivityId) {
                Log::error('TelegramApiVerifier: tg_activity_id not configured in script_params');
                return;
            }
            
            // Find the TG activity
            $tgActivity = \App\Models\QuestActivity::find($tgActivityId);
            if (!$tgActivity) {
                Log::error("TelegramApiVerifier: TG activity not found for ID: {$tgActivityId}");
                return;
            }

            // Use ReputationCalculator to log the points
            $logData = $this->reputationCalculator->logActivityPoints(
                userId: $userId,
                activityId: $tgActivity->id,
                pointsAwarded: $repPoints,
                questId: $quest->id,
                source: 'quest'
            );

            // Insert the log entry
            $logEntry = QuestActivityLog::create($logData);
            
            // Update points_by_filter_entries table
            PointsByFilterEntry::updateFromLogEntries([$logData]);
            
            // Refresh user's total score
            app(\App\Services\LocalReputationScoreService::class)->refreshAndPersistUserTotalScore($userId);
            
            // Clear dashboard cache
            \Illuminate\Support\Facades\Cache::forget("dashboard_data_user_{$userId}");
            \Illuminate\Support\Facades\Cache::forget("profile_data_user_{$userId}");
            \Illuminate\Support\Facades\Cache::forget("reputation_scores_user_{$userId}");
            \Illuminate\Support\Facades\Cache::forget("quest_completions_user_{$userId}");
            
            // Clear all user-related caches
            \Illuminate\Support\Facades\Cache::flush(); // Nuclear option - clear all cache
            
            Log::info("TelegramApiVerifier: Logged {$repPoints} points to TG activity", [
                'user_id' => $userId,
                'activity_id' => $tgActivity->id,
                'activity_name' => $tgActivity->name,
                'log_id' => $logEntry->id,
                'points' => $repPoints
            ]);
            
        } catch (\Exception $e) {
            Log::error('TelegramApiVerifier: Failed to log converted points', [
                'user_id' => $userId,
                'points' => $repPoints,
                'error' => $e->getMessage()
            ]);
        }
    }
}
