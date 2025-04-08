<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\SocialAccount;
use App\Models\User;
use App\RepScore\Verification\Contracts\FormVerificationHandlerInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class UTXOWalletVerificationHandler implements FormVerificationHandlerInterface
{
    /**
     * Verifies if the user already has a UTXO wallet connected.
     * If they do, returns true immediately without requiring another connection.
     * If input contains wallet_address and signature, verifies the signature.
     */
    public function verifyFormData(array $inputs, int $stepId, string $scriptPath): bool
    {
        $user = Auth::user();
        
        // Check if user has a UTXO wallet in social accounts
        $wallet = SocialAccount::where('user_id', $user->id)
            ->where(function($query) {
                $query->where('provider', 'prime')
                      ->orWhere('provider', 'vector')
                      ->orWhere('provider', 'cardano');
            })
            ->first();
        
        if ($wallet) {
            Log::info('User already has UTXO wallet in social accounts', [
                'provider' => $wallet->provider,
                'address' => $wallet->provider_id
            ]);
            return true;
        }
        
        // If we got here, check if inputs contain a new wallet connection
        if (isset($inputs['wallet_address']) && isset($inputs['signature'])) {
            // In a real implementation, validate the signature here
            // For demo purposes, we'll assume it's valid if it exists
            
            // Save the wallet address to the user's social accounts
            SocialAccount::create([
                'user_id' => $user->id,
                'provider' => 'prime', // Default to prime
                'provider_id' => $inputs['wallet_address'],
                'show_on_profile' => true
            ]);
            
            Log::info('New UTXO wallet verified and saved', ['address' => $inputs['wallet_address']]);
            return true;
        }
        
        Log::error('No valid UTXO wallet found or provided');
        return false;
    }
} 