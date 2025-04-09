<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\User;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PoolPerformanceVerificationHandler implements ActionVerificationHandlerInterface
{
    /**
     * Calls an external API to verify the action.
     * Assumes that the $params contain a key 'script_path' used to build the API endpoint.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        $scriptApiUrl = config('services.verification.base_url');
        $scriptPath   = $params['script_path'] ?? 'default';

        //TODO: This is empty if user haven't connected their stake pool yet - we should handle this case with a message
        $stakePool = $user->socialAccounts()->withoutGlobalScopes()->where('provider', 'stake_pool')->first();
        if ($stakePool) {
            $params['poolBech32'] = $stakePool->provider_id;
        } else {
            Log::error('PoolPerformanceVerificationHandler: No stake pool found for user', ['userId' => $user->id]);
            return false;
        }

        try {
            Log::info('PoolPerformanceVerificationHandler: making API request', [
                'url'    => "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                'params' => $params,
            ]);
            $response = Http::post("{$scriptApiUrl}/api/scripts/{$scriptPath}", $params);
            Log::info('PoolPerformanceVerificationHandler: API response', ['response' => $response->json()]);
            return $response->successful() && $response->json('result') === 'success';
        } catch (\Exception $e) {
            Log::error('ApiActionVerificationHandler: exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
