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
                // Normalize to bech32 (addr1* or addr_test1*) if a hex/raw address is provided
                $storedAddress = $walletAddress;
                if (!preg_match('/^(addr1|addr_test1)/', $walletAddress)) {
                    $converted = $this->hexToBech32Address($walletAddress, $isTestnet);
                    if ($converted) {
                        $storedAddress = $converted;
                    }
                }

                SocialAccount::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'provider' => 'prime'
                    ],
                    [
                        'provider_id' => $storedAddress,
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
                    'address_original' => $walletAddress,
                    'address_stored' => $storedAddress,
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
     * Convert a hex/raw UTXO address (CIP-19 bytes) to bech32 addr/addr_test format.
     * Returns null on failure.
     */
    private function hexToBech32Address(string $hexAddress, bool $isTestnet = false): ?string
    {
        $hexAddress = strtolower(trim($hexAddress));
        if (!preg_match('/^[0-9a-f]+$/', $hexAddress)) {
            return null;
        }
        $bytes = @hex2bin($hexAddress);
        if ($bytes === false) {
            return null;
        }
        // Convert 8-bit bytes to 5-bit words
        $words = $this->convertBits(array_values(unpack('C*', $bytes)), 8, 5, true);
        if ($words === null) {
            return null;
        }
        $hrp = $isTestnet ? 'addr_test' : 'addr';
        return $this->bech32Encode($hrp, $words);
    }

    private function bech32Encode(string $hrp, array $data): ?string
    {
        $charset = 'qpzry9x8gf2tvdw0s3jn54khce6mua7l';
        $checksum = $this->bech32CreateChecksum($hrp, $data);
        if ($checksum === null) {
            return null;
        }
        $combined = array_merge($data, $checksum);
        $encoded = $hrp . '1';
        foreach ($combined as $value) {
            if (!is_int($value) || $value < 0 || $value > 31) return null;
            $encoded .= $charset[$value];
        }
        return $encoded;
    }

    private function bech32CreateChecksum(string $hrp, array $data): ?array
    {
        $values = array_merge($this->bech32HrpExpand($hrp), $data, [0, 0, 0, 0, 0, 0]);
        $poly = $this->bech32Polymod($values) ^ 1;
        $checksum = [];
        for ($i = 0; $i < 6; $i++) {
            $checksum[] = ($poly >> (5 * (5 - $i))) & 31;
        }
        return $checksum;
    }

    private function bech32HrpExpand(string $hrp): array
    {
        $ret = [];
        $len = strlen($hrp);
        for ($i = 0; $i < $len; $i++) {
            $ret[] = ord($hrp[$i]) >> 5;
        }
        $ret[] = 0;
        for ($i = 0; $i < $len; $i++) {
            $ret[] = ord($hrp[$i]) & 31;
        }
        return $ret;
    }

    private function bech32Polymod(array $values): int
    {
        $generator = [0x3b6a57b2, 0x26508e6d, 0x1ea119fa, 0x3d4233dd, 0x2a1462b3];
        $chk = 1;
        foreach ($values as $value) {
            $b = $chk >> 25;
            $chk = (($chk & 0x1ffffff) << 5) ^ $value;
            for ($i = 0; $i < 5; $i++) {
                if ((($b >> $i) & 1) === 1) {
                    $chk ^= $generator[$i];
                }
            }
        }
        return $chk;
    }

    /**
     * Convert bits from one base to another. Used for 8->5 conversion.
     * Ported conceptually from reference implementations.
     */
    private function convertBits(array $data, int $fromBits, int $toBits, bool $pad = true): ?array
    {
        $acc = 0;
        $bits = 0;
        $ret = [];
        $maxv = (1 << $toBits) - 1;
        $maxAcc = (1 << ($fromBits + $toBits - 1)) - 1;
        foreach ($data as $value) {
            if ($value < 0 || ($value >> $fromBits)) {
                return null;
            }
            $acc = (($acc << $fromBits) | $value) & $maxAcc;
            $bits += $fromBits;
            while ($bits >= $toBits) {
                $bits -= $toBits;
                $ret[] = ($acc >> $bits) & $maxv;
            }
        }
        if ($pad) {
            if ($bits > 0) {
                $ret[] = ($acc << ($toBits - $bits)) & $maxv;
            }
        } elseif ($bits >= $fromBits || ((($acc << ($toBits - $bits)) & $maxv) !== 0)) {
            return null;
        }
        return $ret;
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