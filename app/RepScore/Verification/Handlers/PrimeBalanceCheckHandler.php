<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\SocialAccount;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PrimeBalanceCheckHandler implements ActionVerificationHandlerInterface
{
    /**
     * Verifies if the user has a Prime wallet with sufficient balance
     * using Verification Services API.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        Log::info('PrimeBalanceCheckHandler: START verifyAction', [
            'user_id' => $user->id,
            'step_id' => $stepId,
            'params' => $params
        ]);

        $scriptApiUrl = config('services.verification.base_url');
        $scriptPath = $params['script_path'] ?? 'PrimeBalanceCheck';

        // Get Prime social account that starts with addr1
        $primeAccount = SocialAccount::where('user_id', $user->id)
            ->where('provider', 'prime')
            ->where('provider_id', 'like', 'addr1%')
            ->first();

        if (!$primeAccount) {
            Log::info('No valid Prime account found for balance check', [
                'user_id' => $user->id,
                'step_id' => $stepId
            ]);
            return false;
        }

        try {
            // Prepare parameters for Verification Services API
            $apiParams = [
                'address' => $primeAccount->provider_id,
                'minimumBalance' => $params['minimumBalance'] ?? 1000000,
                'network' => $params['network'] ?? 'mainnet'
            ];

            Log::info('PrimeBalanceCheckHandler: making API request to Verification Services', [
                'url' => "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                'params' => $apiParams,
            ]);

            $response = Http::post("{$scriptApiUrl}/api/scripts/{$scriptPath}", $apiParams);
            Log::info('PrimeBalanceCheckHandler: API response', ['response' => $response->json()]);
            
            return $response->successful() && $response->json('result') === 'success';
            
        } catch (\Exception $e) {
            Log::error('PrimeBalanceCheckHandler: exception', [
                'error' => $e->getMessage(),
                'address' => $primeAccount->provider_id,
                'user_id' => $user->id
            ]);
            return false;
        }
    }
} 