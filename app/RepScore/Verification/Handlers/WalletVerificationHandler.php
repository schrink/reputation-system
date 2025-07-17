<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\SocialAccount;
use App\Models\User;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use Illuminate\Support\Facades\Auth;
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
            'step_id' => $stepId
        ]);

        switch ($network) {
            case 'prime':
                return $this->verifyPrimeWallet($user, $isTestnet, $isStakingAddress);
                
            case 'cardano':
                return $this->verifyCardanoWallet($user, $isTestnet, $isStakingAddress);
                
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
        // Check if user has a Prime wallet in social accounts
        $primeWallet = SocialAccount::where('user_id', $user->id)
            ->where('provider', 'prime')
            ->where('provider_id', 'like', 'addr1%') // Prime addresses start with addr1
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
     * Verify Cardano wallet
     */
    private function verifyCardanoWallet(User $user, bool $isTestnet, bool $isStakingAddress): bool
    {
        $query = SocialAccount::where('user_id', $user->id)
            ->where('provider', 'cardano');
            
        if ($isStakingAddress) {
            $query->where('provider_id', 'like', 'stake%');
        } else {
            $query->where('provider_id', 'like', 'addr%');
        }
        
        $wallet = $query->first();
        
        if ($wallet) {
            Log::info('WalletVerificationHandler: Cardano wallet found', [
                'user_id' => $user->id,
                'address' => $wallet->provider_id,
                'isStakingAddress' => $isStakingAddress
            ]);
            return true;
        }
        
        Log::info('WalletVerificationHandler: No Cardano wallet found', [
            'user_id' => $user->id,
            'isStakingAddress' => $isStakingAddress
        ]);
        return false;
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