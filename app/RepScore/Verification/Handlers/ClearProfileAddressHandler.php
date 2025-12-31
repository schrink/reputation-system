<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\User;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use Illuminate\Support\Facades\Log;

/**
 * Clears the user's profile_address to allow them to regenerate identity on mainnet.
 * This handler always returns true after clearing the profile_address.
 */
class ClearProfileAddressHandler implements ActionVerificationHandlerInterface
{
    /**
     * Clears the profile_address from user's profile so they can go through
     * the identity generation flow again on mainnet.
     *
     * @param array $params  Extracted parameters from the quest step.
     * @param int   $stepId  The quest step identifier.
     * @param User  $user    The authenticated user.
     *
     * @return bool Always returns true after clearing.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        Log::info('ClearProfileAddressHandler: Clearing profile_address for mainnet migration', [
            'user_id' => $user->id,
            'old_profile_address' => $user->profile['profile_address'] ?? null,
            'old_identity_network' => $user->identity_network ?? null,
        ]);

        // Get current profile
        $profile = $user->profile ?? [];
        
        // Store old profile_address for reference (in case we need to rollback)
        $oldProfileAddress = $profile['profile_address'] ?? null;
        
        // Clear the profile_address
        $profile['profile_address'] = null;
        
        // Optionally store the old address for reference
        if ($oldProfileAddress) {
            $profile['testnet_profile_address'] = $oldProfileAddress;
        }
        
        // Save the updated profile
        $user->profile = $profile;
        $user->save();

        Log::info('ClearProfileAddressHandler: Profile address cleared successfully', [
            'user_id' => $user->id,
            'testnet_profile_address_backup' => $oldProfileAddress,
        ]);

        // Store redirect URL in session for frontend to pick up
        session(['quest_redirect_url' => '/generate-identity']);

        return true;
    }
}

