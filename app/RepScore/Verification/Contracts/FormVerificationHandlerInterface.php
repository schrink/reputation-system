<?php

namespace App\RepScore\Verification\Contracts;

interface FormVerificationHandlerInterface
{
    /**
     * Verifies the provided form inputs for a given step.
     *
     * @param array $inputs The form data (already processed, e.g. with hashed passwords).
     * @param int   $stepId The quest step identifier.
     *
     * @return bool True if the verification passes; false otherwise.
     */
    public function verifyFormData(array $inputs, int $stepId, string $scriptPath): mixed;
}
