<?php

namespace App\RepScore\Verification\Traits;

use App\Models\QuestStepCompletion;
use Illuminate\Support\Facades\Http;

trait RetryDebugTrait
{
    /**
     * Log API request/response to retry_debug field in QuestStepCompletion
     */
    protected function logApiCallToRetryDebug(
        int $stepId,
        int $userId,
        string $url,
        array $requestParams,
        $response,
        string $mode = 'original_verification',
        string $type = 'api_call',
        ?string $note = null
    ): void {
        try {
            $completion = QuestStepCompletion::where('quest_step_id', $stepId)
                ->where('user_id', $userId)
                ->first();

            if (!$completion) {
                \Log::warning('RetryDebugTrait: No completion found for step_id: ' . $stepId . ', user_id: ' . $userId);
                return;
            }

            $proofs = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
            
            $entry = [
                'mode' => $mode,
                'type' => $type,
                'request' => [
                    'url' => $url,
                    'params' => $requestParams,
                    'json_params' => json_encode($requestParams),
                ],
                'response' => $response ? [
                    'status' => $response->status(),
                    'successful' => $response->successful(),
                    'headers' => $response->headers(),
                    'body_raw' => $response->body(),
                    'json_response' => $response->json(),
                    'response_size' => strlen($response->body()),
                ] : [
                    'status' => null,
                    'successful' => false,
                    'headers' => [],
                    'body_raw' => 'No API call made',
                    'json_response' => null,
                    'response_size' => 0,
                ],
                'note' => $note,
                'ts' => now()->toIso8601String(),
            ];

            $proofs['retry_debug'] = $this->appendRetryDebug($proofs['retry_debug'] ?? null, $entry);
            $completion->proofs = $proofs;
            $completion->save();

        } catch (\Exception $e) {
            \Log::error('RetryDebugTrait: Failed to log API call', [
                'error' => $e->getMessage(),
                'step_id' => $stepId,
                'user_id' => $userId,
                'url' => $url
            ]);
        }
    }

    /**
     * Log exception to retry_debug field
     */
    protected function logExceptionToRetryDebug(
        int $stepId,
        int $userId,
        \Exception $exception,
        array $context = [],
        string $mode = 'original_verification',
        string $type = 'exception'
    ): void {
        try {
            $completion = QuestStepCompletion::where('quest_step_id', $stepId)
                ->where('user_id', $userId)
                ->first();

            if (!$completion) {
                \Log::warning('RetryDebugTrait: No completion found for step_id: ' . $stepId . ', user_id: ' . $userId);
                return;
            }

            $proofs = is_array($completion->proofs) ? $completion->proofs : (json_decode($completion->proofs, true) ?: []);
            
            $entry = [
                'mode' => $mode,
                'type' => $type,
                'error' => [
                    'message' => $exception->getMessage(),
                    'code' => $exception->getCode(),
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine(),
                    'stack_trace' => $exception->getTraceAsString(),
                ],
                'context' => $context,
                'ts' => now()->toIso8601String(),
            ];

            $proofs['retry_debug'] = $this->appendRetryDebug($proofs['retry_debug'] ?? null, $entry);
            $completion->proofs = $proofs;
            $completion->save();

        } catch (\Exception $e) {
            \Log::error('RetryDebugTrait: Failed to log exception', [
                'error' => $e->getMessage(),
                'step_id' => $stepId,
                'user_id' => $userId
            ]);
        }
    }

    /**
     * Append new debug entry to existing retry_debug array
     */
    private function appendRetryDebug($existing, array $entry): array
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
