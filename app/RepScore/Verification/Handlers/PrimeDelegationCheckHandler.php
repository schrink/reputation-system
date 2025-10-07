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

        // Determine network type from params
        $network = $params['network'] ?? 'prime';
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
            
            if ($isTestnet) {
                // Quest requires testnet, but user has mainnet
                $comment = $hasMainnetAddress 
                    ? 'Please connect a testnet Prime wallet address (starting with addr_test1) instead of mainnet address (addr1). This quest requires testnet verification.'
                    : 'No testnet Prime wallet address found. Please connect your testnet Prime wallet to complete this verification.';
            } else {
                // Quest requires mainnet, but user has testnet
                $comment = $hasTestnetAddress 
                    ? 'Please connect a mainnet Prime wallet address (starting with addr1) instead of testnet address (addr_test1). This quest requires mainnet verification.'
                    : 'No mainnet Prime wallet address found. Please connect your mainnet Prime wallet to complete this verification.';
            }
            
            // Set comment in completion proofs
            $completion = \App\Models\QuestStepCompletion::where('quest_step_id', $stepId)
                ->where('user_id', $user->id)
                ->first();
            
            if ($completion) {
                $proofs = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
                $proofs['comment'] = $comment;
                $completion->proofs = $proofs;
                $completion->save();
            }
            
            Log::info('PrimeDelegationCheckHandler: NO VALID PRIME ACCOUNT FOUND', [
                'user_id' => $user->id,
                'step_id' => $stepId,
                'required_network' => $network,
                'is_testnet_quest' => $isTestnet,
                'required_address_prefix' => $addressPrefix,
                'has_testnet_address' => $hasTestnetAddress,
                'has_mainnet_address' => $hasMainnetAddress,
                'comment_set' => $comment,
                'timestamp' => now()->toISOString()
            ]);
            
            // Log to retry_debug field even when no valid address is found
            $this->logApiCallToRetryDebug(
                $stepId,
                $user->id,
                "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                [
                    'address' => 'NO_VALID_ADDRESS_FOUND',
                    'network' => $params['network'] ?? 'prime',
                    'required_address_prefix' => $addressPrefix,
                    'available_addresses' => $allPrimeAccounts->pluck('provider_id')->toArray(),
                    'reason' => 'No valid Prime address found for required network'
                ],
                null, // No response since we didn't make API call
                'original_verification',
                'prime_delegation_check_no_address',
                'No valid Prime address found for required network'
            );
            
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
                    'required_network' => $network ?? 'unknown',
                    'is_testnet_quest' => $isTestnet ?? false,
                    'required_address_prefix' => $addressPrefix ?? 'unknown',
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