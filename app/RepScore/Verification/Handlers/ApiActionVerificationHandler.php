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

            if ($response->json('message')) {
                Log::info('This result has meeage', ['message' => $response->json('message')]);
                //AI Case
                $completion = QuestStepCompletion::find($stepId);
                
                // Get the existing proofs
                $proofs = is_array($completion->proofs) 
                    ? $completion->proofs 
                    : json_decode($completion->proofs, true) ?? [];
                
                // Merge the comment into the proofs
                $proofs['comment'] = $response->json('message');
                
                // Update the entire proofs field
                $completion->proofs = $proofs;
                $completion->save();

                Log::info('Updated completion with message', ['message' => $response->json('message'), 'proofs' => $proofs]);
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('ApiActionVerificationHandler: exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
