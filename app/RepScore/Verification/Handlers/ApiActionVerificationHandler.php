<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\User;
use App\Models\QuestStepCompletion;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApiActionVerificationHandler implements ActionVerificationHandlerInterface
{
    /**
     * Calls an external API to verify the action.
     * Assumes that the $params contain a key 'script_path' used to build the API endpoint.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        $scriptApiUrl = config('services.verification.base_url');
        $scriptPath = $params['script_path'] ?? 'default';

        try {
            Log::info('ApiActionVerificationHandler: making API request', [
                'url' => "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                'params' => $params,
            ]);
            $response = Http::post("{$scriptApiUrl}/api/scripts/{$scriptPath}", $params);
            Log::info('ApiActionVerificationHandler: API response', ['response' => $response->json()]);
            $result = $response->successful() && $response->json('result') === 'success';

            // Ensure a completion record exists (or fetch existing) for attaching debug
            $completion = QuestStepCompletion::firstOrCreate([
                'quest_step_id' => $stepId,
                'user_id' => $user->id,
            ], [
                'status' => 'not_started',
            ]);

            // Append debug entry into proofs->retry_debug
            $proofs = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
            $entry = [
                'mode' => 'original_verification',
                'type' => 'api_action',
                'request' => [
                    'url' => "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                    'params' => $params,
                ],
                'response' => [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ],
                'ts' => now()->toIso8601String(),
            ];
            $proofs['retry_debug'] = self::appendRetryDebug($proofs['retry_debug'] ?? null, $entry);

            // Preserve AI message into comment if present
            if ($response->json('message')) {
                $proofs['comment'] = $response->json('message');
            }
            $completion->proofs = $proofs;
            $completion->save();

            return $result;
        } catch (\Exception $e) {
            Log::error('ApiActionVerificationHandler: exception', ['error' => $e->getMessage()]);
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
