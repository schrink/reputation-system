<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\User;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;

class StreakVerificationHandler implements ActionVerificationHandlerInterface
{
    /**
     * Checks if the user's login streak meets the required value.
     *
     * @param array $params  Extracted parameters from the quest step.
     *                       Expected to contain 'streak_number'.
     * @param int   $stepId  The quest step identifier.
     * @param User  $user    The authenticated user.
     *
     * @return bool True if the user's login streak is greater than or equal to the required value;
     *              false otherwise.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        $requiredStreak = isset($params['streak_number']) ? (int)$params['streak_number'] : 0;
        // Return true if the user's login streak meets the requirement.
        return $user->login_streak >= $requiredStreak;
    }
}
