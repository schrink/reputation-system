<?php

namespace App\RepScore\Verification\Verifiers;

use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\VerificationResult;

class ManualVerifier implements Verifier
{
    public function verify(string $userId, array $stepConfig, array $inputs): VerificationResult
    {
        // Store submission for manual review
        QuestStepSubmission::create([
            'user_id' => $userId,
            'quest_step_id' => $stepConfig['id'],
            'data' => $inputs,
            'status' => 'pending'
        ]);

        return new VerificationResult(true, 'pending', $inputs, 'Awaiting manual approval');
    }
}
