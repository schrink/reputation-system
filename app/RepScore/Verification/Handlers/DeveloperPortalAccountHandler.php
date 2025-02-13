<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\User;

use App\RepScore\Verification\Contracts\FormVerificationHandlerInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class DeveloperPortalAccountHandler implements FormVerificationHandlerInterface
{
    /**
     * Performs a local verification by checking if the submitted email/password match.
     */
    public function verifyFormData(array $inputs, int $stepId, string $scriptPath): bool
    {
        $user = User::where('email', $inputs['email'] ?? '')->first();
        return $user && Hash::check($inputs['password'] ?? '', $user->password);
    }
}
