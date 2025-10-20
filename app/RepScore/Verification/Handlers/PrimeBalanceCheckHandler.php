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

        // Determine network type from params
        $network = $params['network'] ?? 'mainnet';
        $isTestnet = $network === 'testnet' || $network === 'prime_testnet';
        
        // Get appropriate Prime social account based on network
        $addressPrefix = $isTestnet ? 'addr_test1' : 'addr1';
        $primeAccount = SocialAccount::where('user_id', $user->id)
            ->where('provider', 'prime')
            ->where('provider_id', 'like', $addressPrefix . '%')
            ->first();

        if (!$primeAccount) {
            // Check what Prime accounts exist for this user
            $allPrimeAccounts = SocialAccount::where('user_id', $user->id)
                ->where('provider', 'prime')
                ->get();
            
            // Determine the issue and set appropriate comment
            $hasTestnetAddress = $allPrimeAccounts->contains(function($acc) {
                return str_starts_with($acc->provider_id, 'addr_test1');
            });
            
            $hasMainnetAddress = $allPrimeAccounts->contains(function($acc) {
                return str_starts_with($acc->provider_id, 'addr1');
            });
            
            // Determine reason for failure
            $reason = '';
            if ($isTestnet) {
                // Quest requires testnet, but user has mainnet
                $comment = $hasMainnetAddress 
                    ? 'Please connect a testnet Prime wallet address (starting with addr_test1) instead of mainnet address (addr1). This quest requires testnet verification.'
                    : 'No testnet Prime wallet address found. Please connect your testnet Prime wallet to complete this verification.';
                $reason = $hasMainnetAddress ? 'wrong_network_type' : 'no_testnet_address';
            } else {
                // Quest requires mainnet, but user has testnet
                $comment = $hasTestnetAddress 
                    ? 'Please connect a mainnet Prime wallet address (starting with addr1) instead of testnet address (addr_test1). This quest requires mainnet verification.'
                    : 'No mainnet Prime wallet address found. Please connect your mainnet Prime wallet to complete this verification.';
                $reason = $hasTestnetAddress ? 'wrong_network_type' : 'no_mainnet_address';
            }
            
            // Prepare enhanced proofs with all required fields
            $enhancedProofs = [
                'script_path' => $scriptPath,
                'network' => $network,
                'isTestnet' => $isTestnet ? 'true' : 'false',
                'minimumBalance' => (string)($params['minimumBalance'] ?? 1000000),
                'attempted_accounts' => $allPrimeAccounts->pluck('provider_id')->toArray(),
                'selected_account' => null, // No valid account found
                'min_required_balance' => (int)($params['minimumBalance'] ?? 1000000),
                'network_checked' => $network,
                'reason' => $reason,
                'comment' => $comment
            ];
            
            // Set enhanced proofs in completion
            $completion = \App\Models\QuestStepCompletion::where('quest_step_id', $stepId)
                ->where('user_id', $user->id)
                ->first();
            
            if ($completion) {
                $completion->proofs = $enhancedProofs;
                $completion->save();
            }
            
            Log::info('PrimeBalanceCheckHandler: NO VALID PRIME ACCOUNT FOUND', [
                'user_id' => $user->id,
                'step_id' => $stepId,
                'required_network' => $network,
                'is_testnet_quest' => $isTestnet,
                'required_address_prefix' => $addressPrefix,
                'all_prime_accounts' => $allPrimeAccounts->map(function($acc) use ($addressPrefix) {
                    return [
                        'id' => $acc->id,
                        'provider_id' => $acc->provider_id,
                        'starts_with_addr1' => str_starts_with($acc->provider_id, 'addr1'),
                        'starts_with_addr_test1' => str_starts_with($acc->provider_id, 'addr_test1'),
                        'is_valid_for_quest' => str_starts_with($acc->provider_id, $addressPrefix),
                        'created_at' => $acc->created_at
                    ];
                })->toArray(),
                'total_prime_accounts' => $allPrimeAccounts->count(),
                'has_testnet_address' => $hasTestnetAddress,
                'has_mainnet_address' => $hasMainnetAddress,
                'comment_set' => $comment,
                'verification_service_url' => $scriptApiUrl,
                'script_path' => $scriptPath,
                'timestamp' => now()->toISOString()
            ]);
            
            // Log to retry_debug field even when no valid address is found
            $this->logApiCallToRetryDebug(
                $stepId,
                $user->id,
                "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                [
                    'address' => 'NO_VALID_ADDRESS_FOUND',
                    'minimumBalance' => $params['minimumBalance'] ?? 1000000,
                    'network' => $params['network'] ?? 'mainnet',
                    'required_address_prefix' => $addressPrefix,
                    'available_addresses' => $allPrimeAccounts->pluck('provider_id')->toArray(),
                    'reason' => 'No valid Prime address found for required network'
                ],
                null, // No response since we didn't make API call
                'original_verification',
                'prime_balance_check_no_address',
                'No valid Prime address found for required network'
            );
            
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
            
            $isSuccessful = $response->successful() && $response->json('result') === 'success';
            
            // Prepare enhanced proofs for successful verification
            if ($isSuccessful) {
                $enhancedProofs = [
                    'script_path' => $scriptPath,
                    'network' => $network,
                    'isTestnet' => $isTestnet ? 'true' : 'false',
                    'minimumBalance' => (string)($params['minimumBalance'] ?? 1000000),
                    'attempted_accounts' => [$primeAccount->provider_id],
                    'selected_account' => $primeAccount->provider_id,
                    'min_required_balance' => (int)($params['minimumBalance'] ?? 1000000),
                    'network_checked' => $network,
                    'reason' => 'success',
                    'comment' => 'Prime wallet balance verification successful'
                ];
                
                // Update completion with enhanced proofs
                $completion = \App\Models\QuestStepCompletion::where('quest_step_id', $stepId)
                    ->where('user_id', $user->id)
                    ->first();
                
                if ($completion) {
                    $completion->proofs = $enhancedProofs;
                    $completion->save();
                }
            }
            
            return $isSuccessful;
            
        } catch (\Exception $e) {
            // Prepare enhanced proofs for exception case
            $enhancedProofs = [
                'script_path' => $scriptPath,
                'network' => $network,
                'isTestnet' => $isTestnet ? 'true' : 'false',
                'minimumBalance' => (string)($params['minimumBalance'] ?? 1000000),
                'attempted_accounts' => [$primeAccount->provider_id ?? 'N/A'],
                'selected_account' => $primeAccount->provider_id ?? 'N/A',
                'min_required_balance' => (int)($params['minimumBalance'] ?? 1000000),
                'network_checked' => $network,
                'reason' => 'api_exception',
                'comment' => 'API verification failed with exception: ' . $e->getMessage()
            ];
            
            // Update completion with enhanced proofs for exception
            $completion = \App\Models\QuestStepCompletion::where('quest_step_id', $stepId)
                ->where('user_id', $user->id)
                ->first();
            
            if ($completion) {
                $completion->proofs = $enhancedProofs;
                $completion->save();
            }
            
            // Log exception to retry_debug field
            $this->logExceptionToRetryDebug(
                $stepId,
                $user->id,
                $e,
                [
                    'prime_address' => $primeAccount->provider_id ?? 'N/A',
                    'verification_service_url' => $scriptApiUrl,
                    'script_path' => $scriptPath,
                    'required_network' => $network ?? 'unknown',
                    'is_testnet_quest' => $isTestnet ?? false,
                    'required_address_prefix' => $addressPrefix ?? 'unknown',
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
                'required_network' => $network ?? 'unknown',
                'is_testnet_quest' => $isTestnet ?? false,
                'required_address_prefix' => $addressPrefix ?? 'unknown',
                'timestamp' => now()->toISOString()
            ]);
            return false;
        }
    }
} 