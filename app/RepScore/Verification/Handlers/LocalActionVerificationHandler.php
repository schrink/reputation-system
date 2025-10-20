<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\User;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use Illuminate\Support\Facades\Log;
use App\RepScore\Verification\Handlers\WalletVerificationHandler;

class LocalActionVerificationHandler implements ActionVerificationHandlerInterface
{
    /**
     * Verifies action locally without calling external API for social users
     */
    public function verifyAction(array $params, int $stepId, User $user): bool
    {
        $scriptPath = $params['script_path'] ?? 'unknown';
        
        Log::info('LocalActionVerificationHandler: User without wallet performing quest', [
            'user_id' => $user->id,
            'script_path' => $scriptPath,
            'step_id' => $stepId
        ]);

        // Local verifications based on script_path
        switch ($scriptPath) {
            case 'WalletVerification':
                Log::info('LocalActionVerificationHandler: Delegating WalletVerification to WalletVerificationHandler');
                return app(WalletVerificationHandler::class)->verifyAction($params, $stepId, $user);

            case 'TelegramGroupVerification':
                return $this->verifyTelegramLocally($params, $user);
                
            case 'TwitterFollowVerification':
                return $this->verifyTwitterLocally($params, $user);
                
            case 'streak_verification':
                return $this->verifyStreakLocally($params, $user);
                
            case 'referral_verification':
                return $this->verifyReferralLocally($params, $user);
                
            default:
                // For unknown script_paths, automatically approve for social users
                Log::info('LocalActionVerificationHandler: Auto-approving unknown script_path for social user', [
                    'script_path' => $scriptPath
                ]);
                return true;
        }
    }
    
    private function verifyTelegramLocally(array $params, User $user): bool
    {
        // Check if user has connected Telegram account
        return $user->socialAccounts()->where('provider', 'telegram')->exists();
    }
    
    private function verifyTwitterLocally(array $params, User $user): bool
    {
        // Check if user has connected Twitter account  
        return $user->socialAccounts()->where('provider', 'twitter')->exists();
    }
    
    private function verifyStreakLocally(array $params, User $user): bool
    {
        $requiredStreak = $params['streak_number'] ?? 1;
        return $user->login_streak >= $requiredStreak;
    }
    
    private function verifyReferralLocally(array $params, User $user): bool
    {
        $requiredReferrals = $params['referrals_number'] ?? 1;
        return $user->referrals->count() >= $requiredReferrals;
    }
} 