<?php

namespace App\RepScore\Verification\Verifiers;

use App\Models\User;
use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\VerificationResult;

class WalletVerifier implements Verifier
{
    public function verify(string $userId, array $stepConfig, array $inputs): VerificationResult
    {
        $walletType = $stepConfig['parameters']['type'] ?? 'evm';
        $message = "Verify ownership of {$inputs['address']}";
        $signature = $inputs['signature'];

        $valid = match ($walletType) {
            'evm' => $this->verifyEvmSignature($inputs['address'], $signature, $message),
            'utxo' => $this->verifyUtxoSignature($inputs['address'], $signature, $message),
            default => false
        };

        if ($valid) {
            User::find($userId)->update(['wallet_address' => $inputs['address']]);
        }

        return new VerificationResult(
            $valid,
            $valid ? 'completed' : 'failed',
            ['address' => $inputs['address'], 'type' => $walletType],
            $valid ? 'Wallet verified' : 'Invalid signature'
        );
    }

    private function verifyEvmSignature(string $address, string $signature, string $message): bool
    {
        // Implement actual EVM signature verification
        return true; // Simplified for example
    }

    private function verifyUtxoSignature(string $address, string $signature, string $message): bool
    {
        // Implement UTXO-style signature verification
        return true; // Simplified for example
    }
}
