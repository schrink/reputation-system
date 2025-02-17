<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\FaucetRequest;
use App\Models\User;

use App\RepScore\Verification\Contracts\FormVerificationHandlerInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class FaucetVerificationHandler implements FormVerificationHandlerInterface
{
    /**
     * Performs a local verification by checking if the submitted email/password match.
     */
    public function verifyFormData(array $inputs, int $stepId, string $scriptPath): bool
    {
        $result = FaucetRequest::where('wallet_address', $inputs['wallet_address'])->first();
        if ($result) {
            return true;
        }
        return false;
    }
}
