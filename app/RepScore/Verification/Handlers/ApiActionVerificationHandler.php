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

            if ($result) {
                if ($response->json('message')) {

                    //AI Case
                    $completion = QuestStepCompletion::find($stepId);
                    $completion->proofs['comment'] = $response->json('message');
                    $completion->save();
                }
                return true;
            } else {
                if ($response->json('message')) {

                    //AI Case
                    $completion = QuestStepCompletion::find($stepId);
                    $completion->proofs['comment'] = $response->json('message');
                    $completion->save();
                }
                return false;
            }
        } catch (\Exception $e) {
            Log::error('ApiActionVerificationHandler: exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
