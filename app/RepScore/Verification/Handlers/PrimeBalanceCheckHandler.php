<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\SocialAccount;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use App\RepScore\Verification\Traits\RetryDebugTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PrimeBalanceCheckHandler implements ActionVerificationHandlerInterface
{
    use RetryDebugTrait;
    /**
     * Verifies if the user has a Prime wallet with sufficient balance
     * using Verification Services API.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        Log::info('PrimeBalanceCheckHandler: START verifyAction', [
            'user_id' => $user->id,
            'step_id' => $stepId,
            'params' => $params,
            'verification_service_url' => config('services.verification.base_url'),
            'timestamp' => now()->toISOString()
        ]);

        $scriptApiUrl = config('services.verification.base_url');
        $scriptPath = $params['script_path'] ?? 'PrimeBalanceCheck';

        // Get Prime social account that starts with addr1
        $primeAccount = SocialAccount::where('user_id', $user->id)
            ->where('provider', 'prime')
            ->where('provider_id', 'like', 'addr1%')
            ->first();

        if (!$primeAccount) {
            // Check what Prime accounts exist for this user
            $allPrimeAccounts = SocialAccount::where('user_id', $user->id)
                ->where('provider', 'prime')
                ->get();
            
            Log::info('PrimeBalanceCheckHandler: NO VALID PRIME ACCOUNT FOUND', [
                'user_id' => $user->id,
                'step_id' => $stepId,
                'all_prime_accounts' => $allPrimeAccounts->map(function($acc) {
                    return [
                        'id' => $acc->id,
                        'provider_id' => $acc->provider_id,
                        'starts_with_addr1' => str_starts_with($acc->provider_id, 'addr1'),
                        'created_at' => $acc->created_at
                    ];
                })->toArray(),
                'total_prime_accounts' => $allPrimeAccounts->count(),
                'verification_service_url' => $scriptApiUrl,
                'script_path' => $scriptPath,
                'timestamp' => now()->toISOString()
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

            $fullUrl = "{$scriptApiUrl}/api/scripts/{$scriptPath}";
            
            // Detailed request logging
            Log::info('PrimeBalanceCheckHandler: DETAILED REQUEST DEBUG', [
                'user_id' => $user->id,
                'step_id' => $stepId,
                'prime_account_found' => true,
                'prime_address' => $primeAccount->provider_id,
                'verification_service_url' => $scriptApiUrl,
                'script_path' => $scriptPath,
                'full_api_url' => $fullUrl,
                'request_params' => $apiParams,
                'request_json' => json_encode($apiParams),
                'timestamp' => now()->toISOString()
            ]);

            $response = Http::post($fullUrl, $apiParams);
            
            // Log to retry_debug field for debugging
            $this->logApiCallToRetryDebug(
                $stepId,
                $user->id,
                $fullUrl,
                $apiParams,
                $response,
                'original_verification',
                'prime_balance_check',
                'Prime wallet balance verification'
            );
            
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
                'prime_balance_check_exception'
            );
            
            Log::error('PrimeBalanceCheckHandler: EXCEPTION DETAILED DEBUG', [
                'user_id' => $user->id,
                'step_id' => $stepId,
                'error_message' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'stack_trace' => $e->getTraceAsString(),
                'prime_address' => $primeAccount->provider_id ?? 'N/A',
                'verification_service_url' => $scriptApiUrl,
                'script_path' => $scriptPath,
                'timestamp' => now()->toISOString()
            ]);
            return false;
        }
    }
} 