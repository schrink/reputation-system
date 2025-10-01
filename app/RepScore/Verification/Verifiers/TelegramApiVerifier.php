<?php

namespace App\RepScore\Verification\Verifiers;

use App\Models\SocialAccount;
use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\VerificationResult;
use App\Services\QuestStateMachine;
use App\Services\TelegramApiService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TelegramApiVerifier implements Verifier
{
    public function __construct(
        private TelegramApiService $telegramApiService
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

        // Get user's Telegram account
        $telegramAccount = SocialAccount::where('user_id', $userId)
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
}
