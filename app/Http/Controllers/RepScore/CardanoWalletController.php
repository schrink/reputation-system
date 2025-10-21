<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\QuestStepCompletion;
use App\RepScore\Verification\Handlers\WalletVerificationHandler;
use App\Services\QuestStateMachine;
use App\Services\ReputationCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CardanoWalletController extends Controller
{
    /**
     * Connect and verify Cardano wallet for quest completion
     */
    public function connectWallet(Request $request)
    {
        $request->validate([
            'wallet_address' => 'required|string',
            'signature' => 'required|string',
            'message' => 'required|string',
            'step_id' => 'required|integer',
            'is_testnet' => 'boolean',
            'is_staking_address' => 'boolean'
        ]);

        $user = Auth::user();
        $walletAddress = $request->input('wallet_address');
        $signature = $request->input('signature');
        $message = $request->input('message');
        $stepId = $request->input('step_id');
        $isTestnet = $request->input('is_testnet', false);
        $isStakingAddress = $request->input('is_staking_address', false);
        $network = $request->input('network');
        // Fallback: if network not provided or invalid, derive from step's script_params
        if (!in_array($network, ['cardano', 'prime'], true)) {
            try {
                $step = \App\Models\QuestStep::find($stepId);
                if ($step && $step->script_params) {
                    $sp = is_array($step->script_params) ? $step->script_params : json_decode($step->script_params, true);
                    // script_params[0].attributes.parameters can be object or array of fields
                    if (isset($sp[0]['attributes']['parameters'])) {
                        $params = $sp[0]['attributes']['parameters'];
                        if (is_array($params)) {
                            // array of fields
                            foreach ($params as $p) {
                                if (($p['attributes']['key'] ?? null) === 'network') {
                                    $network = $p['attributes']['value'] ?? null;
                                    break;
                                }
                            }
                        } elseif (is_object($params)) {
                            $paramsArr = (array) $params;
                            $network = $paramsArr['network'] ?? null;
                        } elseif (is_array($params)) {
                            $network = $params['network'] ?? null;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // ignore and default below
            }
        }
        if (!in_array($network, ['cardano', 'prime'], true)) {
            $network = 'cardano';
        }

        Log::info('CardanoWalletController: Wallet connection attempt', [
            'user_id' => $user->id,
            'wallet_address' => $walletAddress,
            'step_id' => $stepId,
            'network' => $network,
            'is_testnet' => $isTestnet,
            'is_staking_address' => $isStakingAddress,
            'signature' => substr($signature, 0, 20) . '...',
            'message' => $message
        ]);

        try {
            $handler = new WalletVerificationHandler();
            
            // Verify and add wallet based on network
            if ($network === 'prime') {
                $success = $handler->verifyAndAddPrimeWallet(
                    $user,
                    $walletAddress,
                    $signature,
                    $isTestnet,
                    $isStakingAddress
                );
            } else {
                $success = $handler->verifyAndAddCardanoWallet(
                    $user,
                    $walletAddress,
                    $signature,
                    $message,
                    $isTestnet,
                    $isStakingAddress
                );
            }

            if ($success) {
                // Use QuestStateMachine to properly handle quest completion and scoring
                $questStateMachine = new QuestStateMachine(new ReputationCalculator());
                $questStateMachine->moveToState(
                    $stepId,
                    $user->id,
                    'completed',
                    ['wallet_address' => $walletAddress]
                );

                // Clear all user-related caches to ensure frontend sees updated data
                \Illuminate\Support\Facades\Cache::forget("user_profile_data_{$user->id}_heavy");
                \Illuminate\Support\Facades\Cache::forget("user_category_stats_{$user->id}");
                \Illuminate\Support\Facades\Cache::forget("user_category_activities_{$user->id}");
                \Illuminate\Support\Facades\Cache::forget("user_category_quests_{$user->id}");
                \Illuminate\Support\Facades\Cache::forget("user_completed_quests_count_{$user->id}");
                \Illuminate\Support\Facades\Cache::forget("user_rank_{$user->id}");

                Log::info('CardanoWalletController: Wallet connected successfully', [
                    'user_id' => $user->id,
                    'wallet_address' => $walletAddress,
                    'step_id' => $stepId
                ]);

                return response()->json([
                    'status' => 'completed',
                    'message' => $network === 'prime' ? 'Prime wallet connected and verified successfully' : 'Cardano wallet connected and verified successfully',
                    'wallet_address' => $walletAddress,
                    'label' => $network === 'prime' ? 'prime_airdrop' : 'cardano_airdrop'
                ]);
            } else {
                Log::warning('CardanoWalletController: Wallet verification failed', [
                    'user_id' => $user->id,
                    'wallet_address' => $walletAddress
                ]);

                return response()->json([
                    'status' => 'failed',
                    'message' => 'Wallet verification failed. Please check your signature and try again.',
                    'error' => 'verification_failed'
                ], 400);
            }
        } catch (\Exception $e) {
            Log::error('CardanoWalletController: Error connecting wallet', [
                'user_id' => $user->id,
                'wallet_address' => $walletAddress,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'failed',
                'message' => 'An error occurred while connecting your wallet.',
                'error' => 'internal_error'
            ], 500);
        }
    }

    /**
     * Check if user already has a Cardano wallet connected
     */
    public function checkExistingWallet(Request $request)
    {
        $user = Auth::user();
        $network = $request->query('network', 'cardano');
        
        $existingWallet = \App\Models\SocialAccount::where('user_id', $user->id)
            ->where('provider', $network === 'prime' ? 'prime' : 'cardano')
            ->first();

        if ($existingWallet) {
            $metadata = is_array($existingWallet->metadata) ? $existingWallet->metadata : (json_decode($existingWallet->metadata ?? '{}', true) ?: []);
            
            return response()->json([
                'has_wallet' => true,
                'wallet_address' => $existingWallet->provider_id,
                'label' => $metadata['label'] ?? ($network === 'prime' ? 'prime' : 'cardano'),
                'verified_at' => $metadata['verified_at'] ?? null
            ]);
        }

        return response()->json([
            'has_wallet' => false
        ]);
    }

    /**
     * Change Cardano wallet address (remove existing and allow re-verification)
     */
    public function changeWallet(Request $request)
    {
        $request->validate([
            'step_id' => 'required|integer',
            'network' => 'nullable|string'
        ]);

        $user = Auth::user();
        $stepId = $request->input('step_id');
        $network = $request->input('network', 'cardano');

        Log::info('CardanoWalletController: Changing wallet address', [
            'user_id' => $user->id,
            'step_id' => $stepId
        ]);

        try {
            // Remove existing wallet from social accounts based on network
            $deletedCount = \App\Models\SocialAccount::where('user_id', $user->id)
                ->where('provider', $network === 'prime' ? 'prime' : 'cardano')
                ->delete();

            // Reset quest step completion status
            QuestStepCompletion::where('user_id', $user->id)
                ->where('quest_step_id', $stepId)
                ->delete();

            // Remove quest points by revoking activity logs (if quest was completed)
            $questStep = \App\Models\QuestStep::find($stepId);
            $quest = null;
            if ($questStep) {
                $quest = \App\Models\Quest::find($questStep->quest_id);
                if ($quest) {
                    // Delete activity logs for this quest (hard delete instead of soft delete)
                    $deletedLogsCount = \App\Models\QuestActivityLog::where('user_id', $user->id)
                        ->where('quest_id', $quest->id)
                        ->whereNull('revoked_at')
                        ->delete();

                    // Mark quest completion as revoked
                    $completion = \App\Models\QuestUserCompletion::where('user_id', $user->id)
                        ->where('quest_id', $quest->id)
                        ->first();
                    
                    if ($completion) {
                        $completion->update([
                            'completed' => false,
                            'revoked_at' => now(),
                            'revoked_reason' => ($network === 'prime' ? 'Prime' : 'Cardano') . ' wallet address changed',
                            'revoked_by_admin' => false
                        ]);
                    }

                    // Refresh user's total reputation score
                    app(\App\Services\LocalReputationScoreService::class)->refreshAndPersistUserTotalScore($user->id);
                    
                    // Clear all user-related caches AFTER score refresh to ensure frontend sees updated data
                    \Illuminate\Support\Facades\Cache::forget("user_profile_data_{$user->id}_heavy");
                    \Illuminate\Support\Facades\Cache::forget("user_category_stats_{$user->id}");
                    \Illuminate\Support\Facades\Cache::forget("user_category_activities_{$user->id}");
                    \Illuminate\Support\Facades\Cache::forget("user_category_quests_{$user->id}");
                    \Illuminate\Support\Facades\Cache::forget("user_completed_quests_count_{$user->id}");
                    \Illuminate\Support\Facades\Cache::forget("user_rank_{$user->id}");
                    
                    Log::info('CardanoWalletController: Deleted quest completion logs', [
                        'user_id' => $user->id,
                        'quest_id' => $quest->id,
                        'deleted_logs' => $deletedLogsCount
                    ]);
                }
            }

            Log::info('CardanoWalletController: Wallet changed successfully', [
                'user_id' => $user->id,
                'step_id' => $stepId,
                'deleted_accounts' => $deletedCount
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Wallet address removed. You can now connect a new wallet.',
                'quest_deleted' => $quest ? true : false
            ]);
        } catch (\Exception $e) {
            Log::error('CardanoWalletController: Error changing wallet', [
                'user_id' => $user->id,
                'step_id' => $stepId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'failed',
                'message' => 'An error occurred while changing your wallet.',
                'error' => 'internal_error'
            ], 500);
        }
    }
}
