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
     * using Koios API for Prime blockchain queries.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        Log::info('PrimeBalanceCheckHandler: START verifyAction', [
            'user_id' => $user->id,
            'step_id' => $stepId,
            'params' => $params
        ]);

        $scriptApiUrl = config('services.verification.base_url');
        $scriptPath = $params['script_path'] ?? 'default';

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

        // Extract minimum balance requirement from params (default to 1 ADA = 1,000,000 lovelace)
        $minimumBalance = $params['minimumBalance'] ?? 1000000;
        $network = $params['network'] ?? 'mainnet';

        try {
            // Use Koios API to check Prime wallet balance
            $balance = $this->getPrimeWalletBalance($primeAccount->provider_id, $network);
            
            if ($balance === null) {
                Log::error('Failed to retrieve Prime wallet balance', [
                    'address' => $primeAccount->provider_id,
                    'user_id' => $user->id
                ]);
                return false;
            }

            // Check if balance meets minimum requirement
            $hasMinimumBalance = $balance >= $minimumBalance;

            Log::info('Prime balance check completed', [
                'address' => $primeAccount->provider_id,
                'balance' => $balance,
                'minimum_required' => $minimumBalance,
                'has_minimum_balance' => $hasMinimumBalance,
                'user_id' => $user->id
            ]);

            return $hasMinimumBalance;
            
        } catch (\Exception $e) {
            Log::error('PrimeBalanceCheckHandler: exception', [
                'error' => $e->getMessage(),
                'address' => $primeAccount->provider_id,
                'user_id' => $user->id
            ]);
            return false;
        }
    }

    /**
     * Get Prime wallet balance using Koios API
     * 
     * @param string $address Prime wallet address
     * @param string $network Network type (mainnet/testnet)
     * @return int|null Balance in lovelace or null if failed
     */
    private function getPrimeWalletBalance(string $address, string $network = 'mainnet'): ?int
    {
        try {
            // Use Koios API endpoint for Prime
            $koiosUrl = $network === 'mainnet' 
                ? config('services.koios.mainnet') 
                : config('services.koios.testnet');
                
            Log::info('PrimeBalanceCheckHandler: Koios API config', [
                'network' => $network,
                'koios_url' => $koiosUrl,
                'address' => $address
            ]);
                
            if (!$koiosUrl) {
                Log::error('Koios API URL not configured for network', ['network' => $network]);
                return null;
            }

            // Query address information from Koios API
            $response = Http::timeout(30)
                ->get("{$koiosUrl}/account_info", [
                    'address' => $address
                ]);

            if (!$response->successful()) {
                Log::error('Koios API request failed', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'address' => $address
                ]);
                return null;
            }

            $data = $response->json();
            
            // Handle Koios API response format
            if (empty($data) || !isset($data[0])) {
                Log::info('No balance data found for address', ['address' => $address]);
                return 0; // Address exists but has no balance
            }

            $accountInfo = $data[0];
            
            // Extract balance from response (Koios returns balance in lovelace)
            $balance = $accountInfo['balance'] ?? 0;
            
            Log::info('Retrieved Prime wallet balance from Koios', [
                'address' => $address,
                'balance' => $balance,
                'balance_ada' => $balance / 1000000
            ]);

            return (int) $balance;
            
        } catch (\Exception $e) {
            Log::error('Error retrieving Prime wallet balance', [
                'error' => $e->getMessage(),
                'address' => $address,
                'network' => $network
            ]);
            return null;
        }
    }

    /**
     * Format balance for display
     * 
     * @param int $lovelace Balance in lovelace
     * @return string Formatted balance with ADA unit
     */
    private function formatBalance(int $lovelace): string
    {
        $ada = $lovelace / 1000000;
        return number_format($ada, 6) . ' ADA';
    }
} 