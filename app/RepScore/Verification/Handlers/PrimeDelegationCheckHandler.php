<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\SocialAccount;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PrimeDelegationCheckHandler implements ActionVerificationHandlerInterface
{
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
            Log::info('PrimeDelegationCheckHandler: API response', ['response' => $response->json()]);
            
            return $response->successful() && $response->json('result') === 'success';
        } catch (\Exception $e) {
            Log::error('PrimeDelegationCheckHandler: exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
} 