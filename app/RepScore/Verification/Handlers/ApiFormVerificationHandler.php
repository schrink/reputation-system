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

            // Persist debug into proofs->retry_debug on the associated completion if exists
            $completion = \App\Models\QuestStepCompletion::find($stepId);
            if ($completion) {
                $proofs = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
                $entry = [
                    'mode' => 'original_verification',
                    'type' => 'api_form',
                    'request' => [
                        'url' => "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                        'params' => $inputs,
                    ],
                    'response' => [
                        'status' => $response->status(),
                        'body' => $response->json(),
                    ],
                    'ts' => now()->toIso8601String(),
                ];
                $proofs['retry_debug'] = self::appendRetryDebug($proofs['retry_debug'] ?? null, $entry);
                $completion->proofs = $proofs;
                $completion->save();
            }

            return $response->successful() && $response->json('result') === 'success';
        } catch (\Exception $e) {
            Log::error('Failed to communicate with the script API', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private static function appendRetryDebug($existing, array $entry)
    {
        if (is_array($existing)) {
            $isAssoc = array_keys($existing) !== range(0, count($existing) - 1);
            if ($isAssoc) {
                return [$existing, $entry];
            }
            $existing[] = $entry;
            return $existing;
        }
        if ($existing) {
            return [$existing, $entry];
        }
        return [$entry];
    }
}
