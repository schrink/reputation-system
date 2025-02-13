<?php

namespace App\RepScore\Verification\Verifiers;

use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\VerificationResult;
use App\Services\QuestStateMachine;
use Illuminate\Support\Facades\Auth;

class VideoVerifier implements Verifier
{
    /**
     * No real verification is needed for this step. Just mark it as completed.
     * TODO: only if > 80% of the video was watched.
     *
     * @param int $stepId
     * @param array $inputs
     * @return VerificationResult
     */
    public function verify(int $stepId, array $inputs): VerificationResult
    {
        app(QuestStateMachine::class)->moveToState(
            stepId: $stepId,
            userId: Auth::id(),
            newStatus: 'completed',
            proofs: []
        );

        return new VerificationResult(
            success: true,
            status: 'completed',
            proof: null,
            message: 'Step status updated.'
        );
    }
}
