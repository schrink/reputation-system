<?php

namespace App\RepScore\Verification\Handlers;

use App\RepScore\Verification\Contracts\FormVerificationHandlerInterface;
use App\RepScore\Verification\Traits\RetryDebugTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApiFormVerificationHandler implements FormVerificationHandlerInterface
{
    use RetryDebugTrait;
    /**
     * Calls an external API to verify the form data.
     */
    public function verifyFormData(array $inputs, int $stepId, string $scriptPath): bool
    {
        $scriptApiUrl = config('services.verification.base_url');
        $user = Auth::user();
        
        try {
            $response = Http::post("{$scriptApiUrl}/api/scripts/{$scriptPath}", $inputs);

            // Log to retry_debug field for debugging
            if ($user) {
                $this->logApiCallToRetryDebug(
                    $stepId,
                    $user->id,
                    "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                    $inputs,
                    $response,
                    'original_verification',
                    'api_form',
                    'API form verification'
                );
            }

            return $response->successful() && $response->json('result') === 'success';
        } catch (\Exception $e) {
            // Log exception to retry_debug field
            if ($user) {
                $this->logExceptionToRetryDebug(
                    $stepId,
                    $user->id,
                    $e,
                    [
                        'verification_service_url' => $scriptApiUrl,
                        'script_path' => $scriptPath,
                        'form_inputs' => $inputs ?? []
                    ],
                    'original_verification',
                    'api_form_exception'
                );
            }
            
            Log::error('Failed to communicate with the script API', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
