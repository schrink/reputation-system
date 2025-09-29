<?php

namespace App\RepScore\Verification\Verifiers;

use App\Models\QuestStep;
use App\Models\QuestStepCompletion;
use App\Models\User;
use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\VerificationResult;
use App\Services\QuestStateMachine;
use App\RepScore\Verification\Factories\FormVerificationHandlerFactory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FormVerifier implements Verifier
{
    /**
     * Verifies form data for a quest step.
     *
     * The verification works in two modes:
     *  1. Manual verification: the step is marked as "pending".
     *  2. Automatic verification: the submitted script_path is used to
     *     determine which handler should verify the form data.
     *     If the verification passes, the step is marked as "completed";
     *     otherwise, it is marked as "rejected".
     *
     * The submitted form data (with any modifications, e.g. hashed passwords)
     * is stored as "proof" so that the user can later review what was submitted.
     *
     * @param int $stepId The quest step identifier.
     * @param array $inputs An array containing at least:
     *                       - "inputs": the form fields,
     *                       - optionally "script_path": identifier for verification.
     *
     * @return VerificationResult
     *
     * @throws ValidationException
     */
    public function verify(int $stepId, array $inputs): VerificationResult
    {
        // Validate that 'inputs' key exists.
        $validator = Validator::make($inputs, [
            'inputs' => 'required|array',
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Retrieve quest step and current user.
        $step = QuestStep::findOrFail($stepId);
        $userId = Auth::id();

        // Retrieve form inputs.
        $formInputs = $inputs['inputs'];

        // Guard: if this step is already completed for this user, do not allow downgrades or re-submission loops
        $existingCompletion = QuestStepCompletion::where('quest_step_id', $stepId)
            ->where('user_id', $userId)
            ->first();
        if ($existingCompletion && $existingCompletion->status === 'completed') {
            return new VerificationResult(
                success: true,
                status: 'completed',
                proof: $existingCompletion->proofs ?? [],
                message: 'Step already completed.'
            );
        }

        // If validation_type is manual, mark as pending.
        if ($step->validation_type === 'manual') {
            $newStatus = 'pending';
            $message = 'Form submitted. Awaiting manual verification.';
            $success = false;
        } else {
            // Automatic verification: use a handler based on the script_path.
            $scriptPath = $inputs['script_path'] ?? null;
            $factory = app(FormVerificationHandlerFactory::class);
            $handler = $factory->make($scriptPath);
            $verified = $handler->verifyFormData($formInputs, $stepId, $scriptPath);
            Log::info('FormVerifier: Verification result', ['verified' => $verified]);

            if (is_bool($verified) && $verified === true) {
                Log::info('FormVerifier: Verification result is boolean true');
                $newStatus = 'completed';
                $message = 'Form verified automatically. Step completed.';
                $success = true;
            } else if ($verified == "pending"){
                Log::info('FormVerifier: Verification result is pending');
                $newStatus = 'autopending';
                $message = 'Form submitted. Awaiting verification.';
                $success = false;
            } else {
                Log::info('FormVerifier: Verification result is not boolean or pending');
                $newStatus = 'locked';
                $message = 'Form verification failed. Step locked.';
                $success = false;
                // Attach a human-readable lock reason into proofs so UI can display why it's locked
                if (!isset($formInputs['comment'])) {
                    $formInputs['comment'] = $message;
                }
            }
        }

        // Delegate the status change to the QuestStateMachine.
        $questStateMachine = app(QuestStateMachine::class);
        // If a password is provided, don't save it.
        if (isset($formInputs['password'])) {
            $formInputs['password'] = '';
        }
        $questStateMachine->moveToState($stepId, $userId, $newStatus, $formInputs);

        return new VerificationResult(
            success: $success,
            status: $newStatus,
            proof: $formInputs,
            message: $message
        );
    }
}
