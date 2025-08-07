<?php

namespace App\RepScore\Verification\Verifiers;

use App\Models\Code;
use App\Models\QuestStep;
use App\Models\SocialAccount;
use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\VerificationResult;
use App\Services\QuestStateMachine;
use Illuminate\Support\Facades\Auth;

class GenerateCode implements Verifier
{
    /**
     * No real verification is needed for this step. Just mark it as completed.
     *
     * @param int $stepId
     * @param array $inputs
     * @return VerificationResult
     */
    public function verify(int $stepId, array $inputs): VerificationResult
    {

        Code::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'quest_id' => QuestStep::find($stepId)->quest_id,
            ],
            [
                'code' => $inputs['code'],
                'claimed' => false, // Reset claimed status when updating code
            ]
        );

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
