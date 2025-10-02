<?php

namespace App\RepScore\Verification\Handlers;

use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use App\RepScore\Verification\Verifiers\TelegramApiVerifier;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class TelegramApiVerificationHandler implements ActionVerificationHandlerInterface
{
    public function verifyAction(array $params, int $stepId, User $user): bool
    {
        // Use the TelegramApiVerifier directly
        $verifier = app(TelegramApiVerifier::class);
        
        try {
            $result = $verifier->verify($stepId, $params);
            return $result->success;
        } catch (\Exception $e) {
            // Log the error and return false
            \Log::error('TelegramApiVerificationHandler error', [
                'step_id' => $stepId,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}
