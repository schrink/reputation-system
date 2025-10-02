<?php

namespace App\Services;

use App\Models\Quest;
use App\Models\QuestActivity;
use App\Models\QuestStepCompletion;
use App\Models\QuestActivityLog;
use App\Models\QuestUserCompletion;
use App\Models\User;
use App\Services\ReputationCalculator;
use App\Services\LocalReputationScoreService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class QuestStateMachine
{
    public function __construct(
        protected ReputationCalculator $reputationCalculator
    )
    {
        // We inject the ReputationCalculator to handle scoring logic
    }

    public function moveToState(
        int    $stepId,
        int    $userId,
        string $newStatus,
        array  $proofs = []
    ): void
    {
        Log::info('QuestStateMachine: moving step to state', [
            'step_id' => $stepId,
            'user_id' => $userId,
            'new_status' => $newStatus,
        ]);
        $completion = QuestStepCompletion::firstOrCreate(
            [
                'quest_step_id' => $stepId,
                'user_id' => $userId,
            ],
            ['status' => 'not_started']
        );

        // Store user-submitted proofs (e.g. quiz answers with correct/incorrect info)
        $completion->proofs = $proofs;

        // Guard: Do not downgrade a completed step or re-trigger awarding for it
        if ($completion->status === 'completed') {
            if ($newStatus !== 'completed') {
                Log::info('QuestStateMachine: ignoring status downgrade on already completed step', [
                    'step_id' => $stepId,
                    'user_id' => $userId,
                    'requested_status' => $newStatus,
                ]);
                return;
            }
            // If it's already completed and requested status is completed, just persist proofs and exit
            $completion->save();
            return;
        }

        // Handle each status case
        switch ($newStatus) {
            case 'locked':
                // Sets a 24h lock period. A separate check can see if locked_at + 24h is expired.
                $completion->locked_at = now();
                $completion->status = 'not_started';
//                $completion->completed_at = null;
                break;

            case 'rejected':
                // This could mean a permanent rejection (no more retries).
                $completion->status = 'rejected';
                $completion->locked_at = null;
//                $completion->completed_at = null;
                break;

            case 'pending':
                // Possibly waiting for manual verification to switch to completed or rejected later.
                $completion->status = 'pending';
                $completion->locked_at = null;
//                $completion->completed_at = null;
                break;

            case 'autopending':
                // Possibly waiting  automated verification to switch to completed or rejected later.
                $completion->status = 'autopending';
                $completion->locked_at = null;
//                $completion->completed_at = null;
                break;

            case 'completed':
                // Mark step completed and check if Quest is also completed.
                $completion->status = 'completed';
                $completion->locked_at = null;
//                $completion->completed_at = now();
                $completion->save();

                // Check if finishing this step completes the entire Quest.
                $this->checkIfQuestCompleted($completion->questStep->quest, $userId);
                return;

            default:
                // Fallback for any other status if needed.
                $completion->status = $newStatus;
                $completion->locked_at = null;
//                $completion->completed_at = null;
                break;
        }

        $completion->save();
    }

    /**
     * Checks if the user completed *all* steps of the quest.
     * If so, handle the entire "quest completion" flow:
     *   - Mark quest as completed
     *   - Attach steps to that record
     *   - Calculate reputation logs & store them
     *   - (Optionally) call external MVP API
     */
    public function checkIfQuestCompleted(Quest $quest, int $userId): void
    {
        $totalSteps = $quest->steps()->count();

        $completedSteps = $quest->steps()
            ->whereHas('stepCompletions', function ($q) use ($userId) {
                $q->where('user_id', $userId)
                    ->where('status', 'completed');
            })
            ->count();

        if ($totalSteps > 0 && $completedSteps === $totalSteps) {
            // 1) Mark the quest as completed in quest_user_completions
            $userCompletion = QuestUserCompletion::updateOrCreate(
                [
                    'quest_id' => $quest->id,
                    'user_id' => $userId,
                ],
                [
                    'completed' => true,
                    'completed_at' => now(),
                    'scores' => json_encode([]),
                ]
            );

            // 2) Attach completed steps to this quest_user_completions record
            $this->attachStepCompletions($quest, $userId, $userCompletion->id);

            // 3) Idempotency guard: if non-revoked logs for this user and quest already exist, skip awarding
            $alreadyAwarded = QuestActivityLog::where('user_id', $userId)
                ->where('quest_id', $quest->id)
                ->whereNull('revoked_at') // Only check non-revoked logs
                ->exists();
            if ($alreadyAwarded) {
                Log::info('QuestStateMachine: quest already awarded (non-revoked logs exist), skipping log insert', [
                    'quest_id' => $quest->id,
                    'user_id' => $userId,
                ]);
                return;
            }

            // 3) Calculate and store scoring logs
            $this->handleQuestActivities($quest, $userId, $userCompletion);
        }
    }

    /**
     * We link each completed step to the quest_user_completion ID,
     * so we know these steps belong to that quest completion record.
     */
    protected function attachStepCompletions(Quest $quest, int $userId, int $questCompletionId): void
    {
        $stepCompletions = QuestStepCompletion::where('user_id', $userId)
            ->whereIn('quest_step_id', $quest->steps->pluck('id'))
            ->get();

        foreach ($stepCompletions as $stepCompletion) {
            $stepCompletion->quest_completion_id = $questCompletionId;
            $stepCompletion->save();
        }
    }

    /**
     * Delegates scoring to the ReputationCalculator, then
     * writes logs and calls the external API
     */
    protected function handleQuestActivities(Quest $quest, int $userId, QuestUserCompletion $userCompletion): void
    {
        // 1) Calculate everything
        $calculated = $this->reputationCalculator->calculate($quest, $userId);

        // 2) Insert logs
        if (!empty($calculated['logEntries'])) {
            QuestActivityLog::insert($calculated['logEntries']);
            
            // Update points_by_filter_entries table
            \App\Models\PointsByFilterEntry::updateFromLogEntries($calculated['logEntries']);
        }

        // 3) Update userCompletion->scores
        $userCompletion->scores = json_encode($calculated['activityScores']);
        $userCompletion->save();

        // 3.1) Keep DB total_score in sync and clear related caches
        try {
            app(LocalReputationScoreService::class)->refreshAndPersistUserTotalScore($userId);
        } catch (\Throwable $e) {
            Log::error('QuestStateMachine: failed to persist total_score after bulk insert', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
        }
        // Invalidate per-user caches
        Cache::forget("dashboard_data_user_{$userId}");
        Cache::forget("profile_data_user_{$userId}");
        Cache::forget("reputation_scores_user_{$userId}");
        Cache::forget("quest_completions_user_{$userId}");
        
        // Clear all user-related caches
        Cache::flush(); // Nuclear option - clear all cache

        // 4) call external MVP API
        $this->sendScoresToMvp($quest, $userId, $calculated['logEntries'], $userCompletion);
    }

    /**
     * Posts the final scores to your external MVP API (if any).
     * If the response fails, you revert the userCompletion->completed = false
     */
    protected function sendScoresToMvp(Quest $quest, int $userId, array $logEntries, QuestUserCompletion $userCompletion): void
    {
        $user = User::find($userId);
        $walletAddress = $user->wallet_address;

        if (!$walletAddress) {
            // KEY CHANGE: Check if user has wallet
            Log::info("User {$userId} has no wallet address - storing scores locally only", [
                'quest_id' => $quest->id,
                'user_id' => $userId,
                'scores' => $logEntries
            ]);
            
            // Mark logs as "locally_stored" instead of "sent_to_api_at"
            QuestActivityLog::where('user_id', $userId)
                ->where('quest_id', $quest->id)
                ->whereNull('sent_to_api_at')
                ->update(['locally_stored_at' => now()]);
                
            return; // Stop without sending to MVP API
        }

        // Build array for external API
        $apiData = array_map(function ($entry) use ($walletAddress) {
            return [
                'walletAddress' => $walletAddress,
                'activityId' => QuestActivity::find($entry['activity_id'])->identifier,
                'score' => $entry['score'],
            ];
        }, $logEntries);

        try {
            $response = Http::withHeaders([
                'X-API-KEY' => config('services.mvp.api_key'),
                'Content-Type' => 'application/json',
            ])->post(config('services.mvp.base_url') . '/score', [
                'scores' => $apiData,
            ]);

            if ($response->successful()) {
                // Mark logs as "sent"
                QuestActivityLog::where('user_id', $userId)
                    ->where('quest_id', $quest->id)
                    ->whereNull('sent_to_api_at')
                    ->update(['sent_to_api_at' => now()]);

                $user->getReputationScores(true); // Refresh scores from cache

                Log::info("Successfully posted score to MVP API, user {$userId}", ['data' => $apiData]);
            } else {
                // Optionally revert userCompletion if external call fails
                $userCompletion->completed = false;
                $userCompletion->save();
                Log::error('Failed to post score to MVP API', ['response' => $response->body()]);
            }
        } catch (\Exception $e) {
            // Optionally revert userCompletion if there's an exception
            $userCompletion->completed = false;
            $userCompletion->save();
            Log::error('Error posting score to MVP API', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Checks if the step is locked for the user.
     * We lock a step for 24h after a failed attempt.
     */
    public function isLocked($stepId, $userId)
    {

        $stepCompletion = QuestStepCompletion::where('quest_step_id', $stepId)
            ->where('user_id', $userId)
            ->first();
        if ($stepCompletion == null) {
            return false;
        }
        return $stepCompletion->locked_at && $stepCompletion->locked_at->addHours(24) > now();
    }

    /**
     * Returns the proof of a step for a user.
     */
    public function getProof($stepId, int|string|null $userId)
    {
        return QuestStepCompletion::where('quest_step_id', $stepId)
            ->where('user_id', $userId)
            ->firstOrFail()
            ->proofs;
    }

}
