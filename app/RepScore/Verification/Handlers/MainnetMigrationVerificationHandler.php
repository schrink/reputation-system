<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\User;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use Illuminate\Support\Facades\Log;

/**
 * Verifies that a user has migrated their identity to mainnet.
 * 
 * This handler checks:
 * 1. User has identity_network = 'mainnet'
 * 2. User has a valid profile_address (not null, not empty, not 'pending')
 */
class MainnetMigrationVerificationHandler implements ActionVerificationHandlerInterface
{
    /**
     * Verifies if the user has successfully migrated to mainnet.
     *
     * @param array $params  Extracted parameters from the quest step (not used for this verification).
     * @param int   $stepId  The quest step identifier.
     * @param User  $user    The authenticated user.
     *
     * @return bool True if the user has migrated to mainnet; false otherwise.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        // Check if identity_network is set to mainnet
        if ($user->identity_network !== 'mainnet') {
            Log::info('MainnetMigrationVerification: User not on mainnet', [
                'user_id' => $user->id,
                'identity_network' => $user->identity_network
            ]);
            return false;
        }

        // Check if user has a valid profile_address
        $profileAddress = $user->profile['profile_address'] ?? null;
        
        if (empty($profileAddress) || $profileAddress === 'pending') {
            Log::info('MainnetMigrationVerification: User has no valid profile_address', [
                'user_id' => $user->id,
                'profile_address' => $profileAddress
            ]);
            return false;
        }

        // Verify the profile_address is a valid Ethereum address format
        if (!$this->isValidEthereumAddress($profileAddress)) {
            Log::info('MainnetMigrationVerification: Invalid profile_address format', [
                'user_id' => $user->id,
                'profile_address' => $profileAddress
            ]);
            return false;
        }

        Log::info('MainnetMigrationVerification: User successfully verified on mainnet', [
            'user_id' => $user->id,
            'identity_network' => $user->identity_network,
            'profile_address' => $profileAddress
        ]);

        return true;
    }

    /**
     * Check if the address is a valid Ethereum address format.
     */
    private function isValidEthereumAddress(string $address): bool
    {
        return preg_match('/^0x[a-fA-F0-9]{40}$/', $address) === 1;
    }
}

