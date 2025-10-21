<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\SocialAccount;
use App\Models\User;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WalletVerificationHandler implements ActionVerificationHandlerInterface
{
    /**
     * Verifies if the user has the required wallet connected for the specified network.
     * For Prime network, checks if user has a Prime wallet with addr1* address.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        $network = $params['network'] ?? 'cardano';
        $isTestnet = filter_var($params['isTestnet'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $isStakingAddress = filter_var($params['isStakingAddress'] ?? false, FILTER_VALIDATE_BOOLEAN);
        
        Log::info('WalletVerificationHandler: verifying wallet', [
            'user_id' => $user->id,
            'network' => $network,
            'isTestnet' => $isTestnet,
            'isStakingAddress' => $isStakingAddress,
            'step_id' => $stepId,
            'params' => $params
        ]);

        switch ($network) {
            case 'prime':
                // If connection data is provided, verify via API and add wallet
                $incomingWalletAddress = $params['walletAddress'] ?? ($params['wallet_address'] ?? null);
                if ($incomingWalletAddress && isset($params['signature'])) {
                    Log::info('WalletVerificationHandler: Found Prime wallet connection data in params', [
                        'user_id' => $user->id,
                        'wallet_address' => $incomingWalletAddress
                    ]);
                    return $this->verifyAndAddPrimeWallet(
                        $user,
                        $incomingWalletAddress,
                        $params['signature'],
                        $isTestnet,
                        $isStakingAddress
                    );
                }
                // Fallback: just check if user already has a Prime wallet connected
                return $this->verifyPrimeWallet($user, $isTestnet, $isStakingAddress);
                
            case 'cardano':
                // For Cardano, check if we have wallet connection data in params
                if (isset($params['walletAddress']) && isset($params['signature']) && isset($params['message'])) {
                    Log::info('WalletVerificationHandler: Found wallet connection data in params', [
                        'user_id' => $user->id,
                        'wallet_address' => $params['walletAddress']
                    ]);
                    return $this->verifyAndAddCardanoWallet(
                        $user, 
                        $params['walletAddress'], 
                        $params['signature'], 
                        $params['message'], 
                        $isTestnet, 
                        $isStakingAddress
                    );
                } else {
                    // Fallback to checking existing wallet
                    Log::info('WalletVerificationHandler: No wallet connection data, checking existing wallet', [
                        'user_id' => $user->id
                    ]);
                    return $this->verifyCardanoWallet($user, $isTestnet, $isStakingAddress);
                }
                
            case 'nexus':
            case 'ethereum':
                return $this->verifyEvmWallet($user, $network);
                
            default:
                Log::warning('WalletVerificationHandler: Unsupported network', ['network' => $network]);
                return false;
        }
    }
    
    /**
     * Verify Prime wallet (addresses starting with addr1)
     */
    private function verifyPrimeWallet(User $user, bool $isTestnet, bool $isStakingAddress): bool
    {
        // Check if user has a Prime wallet in social accounts. Accept both bech32 and hex (01...) formats.
        $primeWallet = SocialAccount::where('user_id', $user->id)
            ->where('provider', 'prime')
            ->where(function($q) {
                $q->where('provider_id', 'like', 'addr1%')
                  ->orWhere('provider_id', 'like', 'addr_test1%')
                  ->orWhere('provider_id', 'like', '01%');
            })
            ->first();
        
        if ($primeWallet) {
            Log::info('WalletVerificationHandler: Prime wallet found', [
                'user_id' => $user->id,
                'address' => $primeWallet->provider_id
            ]);
            return true;
        }
        
        Log::info('WalletVerificationHandler: No Prime wallet found', [
            'user_id' => $user->id,
            'message' => 'User needs to connect Prime wallet'
        ]);
        return false;
    }
    
    /**
     * Verify Cardano wallet - calls API for cryptographic verification and adds to social accounts
     */
    private function verifyCardanoWallet(User $user, bool $isTestnet, bool $isStakingAddress): bool
    {
        // First check if user already has a Cardano wallet
        $existingWallet = SocialAccount::where('user_id', $user->id)
            ->where('provider', 'cardano')
            ->first();
        
        if ($existingWallet) {
            Log::info('WalletVerificationHandler: Cardano wallet already exists', [
                'user_id' => $user->id,
                'address' => $existingWallet->provider_id,
                'isStakingAddress' => $isStakingAddress
            ]);
            return true;
        }
        
        // If no existing wallet, we need wallet address and signature from the quest step
        // This would come from the frontend when user connects their wallet
        Log::info('WalletVerificationHandler: No Cardano wallet found, waiting for wallet connection', [
            'user_id' => $user->id,
            'isStakingAddress' => $isStakingAddress
        ]);
        
        return false;
    }
    
    /**
     * Verify Cardano wallet with API call and add to social accounts
     * This method should be called when we have wallet address and signature
     */
    public function verifyAndAddCardanoWallet(User $user, string $walletAddress, string $signature, string $message, bool $isTestnet = false, bool $isStakingAddress = false): bool
    {
        $scriptApiUrl = config('services.verification.base_url');
        
        $params = [
            'walletAddress' => $walletAddress,
            'network' => 'cardano',
            'signature' => $signature,
            'message' => $message,
            'isTestnet' => $isTestnet,
            'isStakingAddress' => $isStakingAddress
        ];
        
        try {
            Log::info('WalletVerificationHandler: Calling Cardano verification API', [
                'user_id' => $user->id,
                'wallet_address' => $walletAddress,
                'api_url' => "{$scriptApiUrl}/api/scripts/WalletVerification"
            ]);
            
            $response = Http::post("{$scriptApiUrl}/api/scripts/WalletVerification", $params);
            
            Log::info('WalletVerificationHandler: Cardano API response', [
                'user_id' => $user->id,
                'response' => $response->json(),
                'status' => $response->status()
            ]);
            
            if ($response->successful() && $response->json('result') === 'success') {
                // Add/update wallet in social accounts with cardano_airdrop label
                SocialAccount::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'provider' => 'cardano'
                    ],
                    [
                        'provider_id' => $walletAddress,
                        'metadata' => json_encode([
                            'label' => 'cardano_airdrop',
                            'verified_at' => now()->toISOString(),
                            'is_testnet' => $isTestnet,
                            'is_staking_address' => $isStakingAddress
                        ])
                    ]
                );
                
                Log::info('WalletVerificationHandler: Cardano wallet added successfully', [
                    'user_id' => $user->id,
                    'address' => $walletAddress,
                    'label' => 'cardano_airdrop'
                ]);
                
                return true;
            } else {
                Log::warning('WalletVerificationHandler: Cardano wallet verification failed', [
                    'user_id' => $user->id,
                    'wallet_address' => $walletAddress,
                    'api_response' => $response->json()
                ]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error('WalletVerificationHandler: Cardano wallet verification error', [
                'user_id' => $user->id,
                'wallet_address' => $walletAddress,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Verify Prime wallet with API call and add to social accounts
     * Accepts both bech32 (addr1*, addr_test1*) and hex (01...) address formats.
     */
    public function verifyAndAddPrimeWallet(User $user, string $walletAddress, string $signature, bool $isTestnet = false, bool $isStakingAddress = false): bool
    {
        $scriptApiUrl = config('services.verification.base_url');

        $params = [
            'walletAddress' => $walletAddress,
            'network' => 'prime',
            'signature' => $signature,
            'isTestnet' => $isTestnet,
            'isStakingAddress' => $isStakingAddress
        ];

        try {
            Log::info('WalletVerificationHandler: Calling Prime verification API', [
                'user_id' => $user->id,
                'wallet_address' => $walletAddress,
                'api_url' => "{$scriptApiUrl}/api/scripts/WalletVerification"
            ]);

            $response = Http::post("{$scriptApiUrl}/api/scripts/WalletVerification", $params);

            Log::info('WalletVerificationHandler: Prime API response', [
                'user_id' => $user->id,
                'response' => $response->json(),
                'status' => $response->status()
            ]);

            if ($response->successful() && $response->json('result') === 'success') {
                SocialAccount::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'provider' => 'prime'
                    ],
                    [
                        'provider_id' => $walletAddress,
                        'metadata' => json_encode([
                            'label' => 'prime_airdrop',
                            'verified_at' => now()->toISOString(),
                            'is_testnet' => $isTestnet,
                            'is_staking_address' => $isStakingAddress
                        ])
                    ]
                );

                Log::info('WalletVerificationHandler: Prime wallet added successfully', [
                    'user_id' => $user->id,
                    'address' => $walletAddress,
                    'label' => 'prime_airdrop'
                ]);

                return true;
            } else {
                Log::warning('WalletVerificationHandler: Prime wallet verification failed', [
                    'user_id' => $user->id,
                    'wallet_address' => $walletAddress,
                    'api_response' => $response->json()
                ]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error('WalletVerificationHandler: Prime wallet verification error', [
                'user_id' => $user->id,
                'wallet_address' => $walletAddress,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
    
    /**
     * Verify EVM wallet (Ethereum, Nexus)
     */
    private function verifyEvmWallet(User $user, string $network): bool
    {
        // Check if user has a main wallet address set
        if ($user->wallet_address && $this->isEVMAddress($user->wallet_address)) {
            Log::info('WalletVerificationHandler: EVM wallet found in main wallet_address', [
                'user_id' => $user->id,
                'address' => $user->wallet_address
            ]);
            return true;
        }
        
        // Check if user has an EVM wallet in social accounts
        $wallet = SocialAccount::where('user_id', $user->id)
            ->where(function($query) use ($network) {
                if ($network === 'nexus') {
                    $query->where('provider', 'nexus');
                } else {
                    $query->where('provider', 'ethereum')
                          ->orWhere('provider', 'nexus');
                }
            })
            ->first();
        
        if ($wallet) {
            Log::info('WalletVerificationHandler: EVM wallet found in social accounts', [
                'user_id' => $user->id,
                'provider' => $wallet->provider,
                'address' => $wallet->provider_id
            ]);
            return true;
        }
        
        Log::info('WalletVerificationHandler: No EVM wallet found', [
            'user_id' => $user->id,
            'network' => $network
        ]);
        return false;
    }
    
    /**
     * Check if the address is a valid EVM address
     */
    private function isEVMAddress(string $address): bool
    {
        return preg_match('/^0x[a-fA-F0-9]{40}$/', $address) === 1;
    }
} 