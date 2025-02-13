<?php

namespace App\RepScore\Verification\Contracts;

use App\Models\User;

interface ActionVerificationHandlerInterface
{
    /**
     * Performs the action verification.
     *
     * @param array $params Extracted parameters from the quest step.
     * @param int   $stepId The quest step ID.
     * @param User  $user   The authenticated user.
     *
     * @return bool True if verification is successful, false otherwise.
     */
    public function verifyAction(array $params, int $stepId, User $user): bool;
}
