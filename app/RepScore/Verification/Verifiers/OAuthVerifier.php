<?php

namespace App\RepScore\Verification\Verifiers;

use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\VerificationResult;
use Laravel\Socialite\Facades\Socialite;

class OAuthVerifier implements Verifier
{
    public function verify(string $userId, array $stepConfig, array $inputs): VerificationResult
    {
        $provider = $stepConfig['parameters']['provider'];
        $code = $inputs['code'];

        try {
            $token = Socialite::driver($provider)
                ->getAccessTokenResponse($code);

            $user = Socialite::driver($provider)
                ->userFromToken($token['access_token']);

            return new VerificationResult(
                true,
                'completed',
                [
                    'provider' => $provider,
                    'provider_id' => $user->getId(),
                    'email' => $user->getEmail()
                ],
                "Successfully connected {$provider} account"
            );
        } catch (\Exception $e) {
            return new VerificationResult(
                false,
                'failed',
                ['error' => $e->getMessage()],
                "Failed to authenticate with {$provider}"
            );
        }
    }
}
