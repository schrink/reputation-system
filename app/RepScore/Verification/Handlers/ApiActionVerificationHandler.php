<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\User;
use App\Models\QuestStepCompletion;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use App\RepScore\Verification\Traits\RetryDebugTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApiActionVerificationHandler implements ActionVerificationHandlerInterface
{
    use RetryDebugTrait;
    /**
     * Calls an external API to verify the action.
     * Assumes that the $params contain a key 'script_path' used to build the API endpoint.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        $scriptApiUrl = config('services.verification.base_url');
        $scriptPath = $params['script_path'] ?? 'default';

        // Allow this specific verification to always pass if wallet is missing (for social users)
        if ($scriptPath === 'TwitterFollowVerification') {
         //TODO: Add logic to verify Twitter follow status
            return true;
        }

        try {
            Log::info('ApiActionVerificationHandler: making API request', [
                'url' => "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                'params' => $params,
            ]);
            $response = Http::post("{$scriptApiUrl}/api/scripts/{$scriptPath}", $params);
            
            // Log to retry_debug field for debugging
            $this->logApiCallToRetryDebug(
                $stepId,
                $user->id,
                "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                $params,
                $response,
                'original_verification',
                'api_action',
                'API action verification'
            );
            
            Log::info('ApiActionVerificationHandler: API response', ['response' => $response->json()]);
            
            // Preserve AI message into comment if present
            $completion = QuestStepCompletion::where('quest_step_id', $stepId)
                ->where('user_id', $user->id)
                ->first();
            
            if ($completion && $response->json('message')) {
                $proofs = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
                $proofs['comment'] = $response->json('message');
                $completion->proofs = $proofs;
                $completion->save();
            }
            
            return $response->successful() && $response->json('result') === 'success';
        } catch (\Exception $e) {
            // Log exception to retry_debug field
            $this->logExceptionToRetryDebug(
                $stepId,
                $user->id,
                $e,
                [
                    'verification_service_url' => $scriptApiUrl,
                    'script_path' => $scriptPath,
                    'api_params' => $params ?? []
                ],
                'original_verification',
                'api_action_exception'
            );
            
            Log::error('ApiActionVerificationHandler: exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
