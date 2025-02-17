<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\FaucetRequest;


use App\RepScore\Verification\Contracts\FormVerificationHandlerInterface;

class FaucetVerificationHandler implements FormVerificationHandlerInterface
{
    /**
     * Performs a local verification by checking if the submitted email/password match.
     */
    public function verifyFormData(array $inputs, int $stepId, string $scriptPath): bool
    {
        $result = FaucetRequest::where('address', $inputs['wallet_address'])->first();
        // check that it is nexus address
        $isEthereum = preg_match('/^0x[a-fA-F0-9]{40}$/', $inputs['wallet_address']);
        if ($result && $isEthereum) {
            return true;
        }
        return false;
    }
}
