<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\SocialAccount;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use App\RepScore\Verification\Traits\RetryDebugTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PrimeDelegationCheckHandler implements ActionVerificationHandlerInterface
{
    use RetryDebugTrait;
    /**
     * Verifies if the user has a Prime social account with an addr1 address
     * and sends it to the verification API.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        $scriptApiUrl = config('services.verification.base_url');
        $scriptPath = $params['script_path'] ?? 'default';

        // Get Prime social account that starts with addr1
        $primeAccount = SocialAccount::where('user_id', $user->id)
            ->where('provider', 'prime')
            ->where('provider_id', 'like', 'addr1%')
            ->first();

        if (!$primeAccount) {
            Log::info('No valid Prime account found for delegation check');
            return false;
        }

        try {
            $apiParams = [
                'address' => $primeAccount->provider_id,
                'network' => 'prime'
            ];

            Log::info('PrimeDelegationCheckHandler: making API request', [
                'url' => "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                'params' => $apiParams,
            ]);

            $response = Http::post("{$scriptApiUrl}/api/scripts/{$scriptPath}", $apiParams);
            
            // Log to retry_debug field for debugging
            $this->logApiCallToRetryDebug(
                $stepId,
                $user->id,
                "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                $apiParams,
                $response,
                'original_verification',
                'prime_delegation_check',
                'Prime delegation verification'
            );
            
            Log::info('PrimeDelegationCheckHandler: API response', ['response' => $response->json()]);
            
            return $response->successful() && $response->json('result') === 'success';
        } catch (\Exception $e) {
            // Log exception to retry_debug field
            $this->logExceptionToRetryDebug(
                $stepId,
                $user->id,
                $e,
                [
                    'prime_address' => $primeAccount->provider_id ?? 'N/A',
                    'verification_service_url' => $scriptApiUrl,
                    'script_path' => $scriptPath,
                    'api_params' => $apiParams ?? []
                ],
                'original_verification',
                'prime_delegation_check_exception'
            );
            
            Log::error('PrimeDelegationCheckHandler: exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
} 