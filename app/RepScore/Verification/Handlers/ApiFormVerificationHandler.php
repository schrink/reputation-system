<?php

namespace App\RepScore\Verification\Handlers;

use App\RepScore\Verification\Contracts\FormVerificationHandlerInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApiFormVerificationHandler implements FormVerificationHandlerInterface
{
    /**
     * Calls an external API to verify the form data.
     */
    public function verifyFormData(array $inputs, int $stepId, string $scriptPath): bool
    {
        $scriptApiUrl = config('services.verification.base_url');
        // Assume $inputs already contain all needed keys.
        try {
            $response = Http::post("{$scriptApiUrl}/api/scripts/{$scriptPath}", $inputs);

            return $response->successful() && $response->json('result') === 'success';
        } catch (\Exception $e) {
            Log::error('Failed to communicate with the script API', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
