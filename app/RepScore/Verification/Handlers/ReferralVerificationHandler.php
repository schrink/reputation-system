<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\User;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;

class ReferralVerificationHandler implements ActionVerificationHandlerInterface
{
    /**
     * Checks if the user's referral count meets or exceeds the required number.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        $requiredReferrals = isset($params['referrals_number']) ? (int)$params['referrals_number'] : 0;
        return $user->referrals->count() >= $requiredReferrals;
    }
}
