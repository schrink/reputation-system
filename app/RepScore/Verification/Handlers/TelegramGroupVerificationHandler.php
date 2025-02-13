<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\SocialAccount;
use App\Models\User;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use Illuminate\Support\Facades\Log;

class TelegramGroupVerificationHandler implements ActionVerificationHandlerInterface
{
    /**
     * For Telegram verification, retrieve the user's Telegram social account and
     * add required parameters. Then (if desired) call an API or simply return true.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        $account = SocialAccount::where('user_id', $user->id)
            ->where('provider', 'telegram')
            ->first();

        if (!$account) {
            return false;
        }

        // Add required parameters for Telegram verification.
        $params['botToken'] = env('TELEGRAM_TOKEN');
        $params['userId']   = $account->provider_id;

        Log::info('TelegramGroupVerificationHandler: prepared parameters', $params);

        // In this example we assume the verification passes.
        return true;
    }
}
