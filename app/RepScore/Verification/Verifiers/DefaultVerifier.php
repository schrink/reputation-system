<?php

namespace App\RepScore\Verification\Verifiers;

use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\VerificationResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DefaultVerifier implements Verifier
{
    public function verify($userId, array $stepData, array $inputs): VerificationResult
    {
        // Replicate original generic verification
        try {
            $response = Http::post(config('services.verification.base_url') . "/{$stepData['script_path']}", [
                'user_id' => $userId,
                'inputs' => $inputs
            ]);

            return new VerificationResult(
                $response->successful(),
                $response->json('status', 'failed'),
                $response->json('proof', [])
            );
        } catch (\Exception $e) {
            Log::error("Legacy verification failed: {$e->getMessage()}");
            return new VerificationResult(false, 'error');
        }
    }
}
