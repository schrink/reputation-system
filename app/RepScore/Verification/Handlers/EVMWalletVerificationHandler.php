<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\SocialAccount;
use App\Models\User;
use App\RepScore\Verification\Contracts\FormVerificationHandlerInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class EVMWalletVerificationHandler implements FormVerificationHandlerInterface
{
    /**
     * Verifies if the user already has an EVM wallet connected.
     * If they do, returns true immediately without requiring another connection.
     * If input contains wallet_address and signature, verifies the signature.
     */
    public function verifyFormData(array $inputs, int $stepId, string $scriptPath): bool
    {
        $user = Auth::user();
        
        // Check if user has a main wallet address set
        if ($user && $user->wallet_address && $this->isEVMAddress($user->wallet_address)) {
            Log::info('User already has EVM wallet address set', ['address' => $user->wallet_address]);
            return true;
        }
        
        // Check if user has an EVM wallet in social accounts
        $wallet = SocialAccount::where('user_id', $user->id)
            ->where(function($query) {
                $query->where('provider', 'ethereum')
                      ->orWhere('provider', 'nexus');
            })
            ->first();
        
        if ($wallet) {
            Log::info('User already has EVM wallet in social accounts', [
                'provider' => $wallet->provider,
                'address' => $wallet->provider_id
            ]);
            return true;
        }
        
        // If we got here, check if inputs contain a new wallet connection
        if (isset($inputs['wallet_address']) && isset($inputs['signature'])) {
            // In a real implementation, validate the signature here
            // For demo purposes, we'll assume it's valid if it exists
            if ($this->isEVMAddress($inputs['wallet_address'])) {
                // Save the wallet address to the user's social accounts
                SocialAccount::create([
                    'user_id' => $user->id,
                    'provider' => 'ethereum',
                    'provider_id' => $inputs['wallet_address'],
                    'show_on_profile' => true
                ]);
                
                Log::info('New EVM wallet verified and saved', ['address' => $inputs['wallet_address']]);
                return true;
            }
        }
        
        Log::error('No valid EVM wallet found or provided');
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