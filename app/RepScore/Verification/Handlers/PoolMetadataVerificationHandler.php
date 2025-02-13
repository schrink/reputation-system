<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\Code;
use App\Models\Quest;
use App\Models\QuestStep;
use App\Models\SocialAccount;
use App\RepScore\Verification\Contracts\FormVerificationHandlerInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PoolMetadataVerificationHandler implements FormVerificationHandlerInterface
{
    /**
     * Calls an external API to verify the form data.
     */
    public function verifyFormData(array $inputs, int $stepId, string $scriptPath): bool
    {
        $code = Code::where('user_id', Auth::id())
            ->where('quest_id', QuestStep::where('id', $stepId)->first()->quest_id)
            ->where('claimed', false)
            ->first();

        if (isset($inputs['ticker'])) {
            $inputs['ticker'] = strtoupper($inputs['ticker']);
        }
        if ($code) {
            $inputs['expectedCode'] = $code->code;
        } else {
            Log::error('Code not found for user', ['userId' => Auth::id(), 'stepId' => $stepId]);
            return false;
        }

        Log::info('Verifying form data', ['inputs' => $inputs, 'stepId' => $stepId]);

        $scriptApiUrl = config('services.verification.base_url');
        // Assume $inputs already contain all needed keys.
        try {
            $response = Http::post("{$scriptApiUrl}/api/scripts/{$scriptPath}", $inputs);
            Log::info('API response', ['response' => $response->json()]);
            $res = $response->successful() && $response->json('result') === 'success';
            if ($res) {
                $cardanoService = app('App\Services\CardanoService');
                $poolId = $cardanoService->getPoolIdFromTicker($inputs['ticker'], $inputs['network']);
                SocialAccount::create([
                    'user_id' => Auth::id(),
                    'provider' => 'stake_pool',
                    'handle' => $inputs['ticker'],
                    'provider_id' => $poolId,
                    'metadata' => [
                        'network' => $inputs['network']
                    ],
                    'show_on_profile' => 'no'
                ]);
                $code->claimed = true;
                $code->save();
            }

            return $res;
        } catch (\Exception $e) {
            Log::error('Failed to communicate with the script API', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
