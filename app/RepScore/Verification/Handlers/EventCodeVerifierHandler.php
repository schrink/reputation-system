<?php

namespace App\RepScore\Verification\Handlers;

use App\RepScore\Verification\Contracts\FormVerificationHandlerInterface;
use Illuminate\Support\Facades\Log;

class EventCodeVerifierHandler implements FormVerificationHandlerInterface
{
    /**
     * Verifies if the provided voucher code matches the hidden code value.
     *
     * @param array $formData The submitted form data.
     * @param int $stepId The quest step ID.
     * @param string|null $scriptPath The script path (optional).
     * @return bool Returns true if the codes match, false otherwise.
     */
    public function verifyFormData(array $formData, int $stepId, ?string $scriptPath): bool
    {
        if (!isset($formData['voucher_code']) || !isset($formData['code_value'])) {
            Log::warning('EventCodeVerifierHandler: Missing voucher_code or code_value in form data.', ['stepId' => $stepId, 'formData' => $formData]);
            return false; // Or throw an exception, depending on desired behavior
        }

        return $formData['voucher_code'] === $formData['code_value'];
    }
} 