<?php

namespace App\RepScore\Verification\Verifiers;

use App\Models\QuestStepCompletion;
use App\Models\QuestStep;
use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\Factories\ActionVerificationHandlerFactory;
use App\RepScore\Verification\Factories\SocialUserVerificationHandlerFactory;
use App\RepScore\Verification\VerificationResult;
use App\Services\QuestStateMachine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ActionVerifier implements Verifier
{
    /**
     * Verifies an action for a quest step.
     *
     * This method validates the input, extracts parameters from the step's script_params,
     * adds the script_path into the parameters for handlers that need it, and then delegates
     * verification to a handler obtained via the factory. Depending on the handler result,
     * the step state is updated via the QuestStateMachine.
     *
     * @param int   $stepId The quest step identifier.
     * @param array $inputs Must contain "step_id" and "script_path".
     *
     * @return VerificationResult
     *
     * @throws ValidationException
     */
    public function verify(int $stepId, array $inputs): VerificationResult
    {
        $validator = Validator::make($inputs, [
            'step_id'     => 'required|integer',
            'script_path' => 'required|string',
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        Log::info('ActionVerifier: Request validated', [
            'step_id'     => $inputs['step_id'],
            'script_path' => $inputs['script_path'],
        ]);

        $user = Auth::user();
        $scriptPath = $inputs['script_path'];
        $step = QuestStep::findOrFail($stepId);

        // Guard: if already completed, avoid re-processing and re-awarding
        $existingCompletion = QuestStepCompletion::where('quest_step_id', $stepId)
            ->where('user_id', $user->id)
            ->first();
        if ($existingCompletion && $existingCompletion->status === 'completed') {
            return new VerificationResult(
                success: true,
                status: 'completed',
                proof: $existingCompletion->proofs ?? [],
                message: 'Step already completed.'
            );
        }

        // Extract parameters from the step's script_params.
        $params = [];
        $this->extractParameters($step->script_params, $params);
        // Inject the script_path into the parameters so that the handler (if needed) can use it.
        $params['script_path'] = $scriptPath;

        // Obtain the proper handler using the factory (social or API based on wallet).
        if (!$user->wallet_address) {
            $factory = app(SocialUserVerificationHandlerFactory::class);
        } else {
            $factory = app(ActionVerificationHandlerFactory::class);
        }
        $handler = $factory->make($scriptPath);

        // Execute the handler.
        $verified = $handler->verifyAction($params, $stepId, $user);

        // Determine new status and message based on the verification result.
        if ($verified) {
            $newStatus = 'completed';
            $message   = 'Verified.';
        } else {
            $newStatus = 'not_started'; // Or 'rejected' depending on your domain.
            $message   = 'Rejected.';
        }

        // Delegate the step state update to the QuestStateMachine.
        // Attach lock reason if locking
        if ($newStatus === 'not_started') {
            $params['comment'] = $params['comment'] ?? 'Verification failed. You can retry after the lock period.';
        }

        $questStateMachine = app(QuestStateMachine::class);
        $questStateMachine->moveToState($stepId, $user->id, $verified ? 'completed' : 'locked', $params);

        return new VerificationResult(
            success: $verified,
            status:  $newStatus,
            proof:   $params,
            message: $message
        );
    }

    /**
     * Recursively extracts parameters from the provided data array.
     *
     * @param array $data   The data to extract parameters from.
     * @param array &$params The resulting parameters.
     *
     * @return void
     */
    private function extractParameters(array $data, array &$params): void
    {
        if (isset($data['attributes']['parameters'])) {
            foreach ($data['attributes']['parameters'] as $parameter) {
                if (isset($parameter['attributes']['key'], $parameter['attributes']['value'])) {
                    $params[$parameter['attributes']['key']] = $parameter['attributes']['value'];
                }
            }
        }
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $this->extractParameters($value, $params);
            }
        }
    }
}
