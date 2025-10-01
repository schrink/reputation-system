<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\SocialAccount;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TxNumNexusVerificationHandler implements ActionVerificationHandlerInterface
{
    /**
     * Calls an external API to verify the action.
     * Assumes that the $params contain a key 'script_path' used to build the API endpoint.
     *
     * This version loops through each address (user wallet and social accounts),
     * sets $params['address'] to the current address, and makes an API request.
     * Returns true if at least one of the requests is successful.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        $scriptApiUrl = config('services.verification.base_url');
        $scriptPath   = $params['script_path'] ?? 'default';

        // Build list of addresses.
        $addresses = [];
        $addresses[] = $user->wallet_address;

        $wallets = SocialAccount::where('user_id', $user->id)
            ->where('provider', $params['network'])
            ->get();

        foreach ($wallets as $wallet) {
            $addresses[] = $wallet->provider_id;
        }

        $verified = false;
        foreach ($addresses as $address) {
            // Merge the current address into parameters.
            $requestParams = array_merge($params, ['address' => $address]);

            try {
                Log::info('TxNumNexusVerificationHandler: making API request', [
                    'url'    => "{$scriptApiUrl}/api/scripts/{$scriptPath}",
                    'params' => $requestParams,
                ]);

                $response = Http::post("{$scriptApiUrl}/api/scripts/{$scriptPath}", $requestParams);
                Log::info('TxNumNexusVerificationHandler: API response', [
                    'address'  => $address,
                    'response' => $response->json()
                ]);

                if ($response->successful() && $response->json('result') === "success") {
                    $verified = true;
                    // Stop further requests if one address verifies successfully.
                    break;
                }
            } catch (\Exception $e) {
                Log::error('TxNumNexusVerificationHandler: exception', [
                    'address' => $address,
                    'error'   => $e->getMessage()
                ]);
            }
        }

        return $verified;
    }
}
