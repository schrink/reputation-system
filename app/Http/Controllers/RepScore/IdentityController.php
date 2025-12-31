<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Services\IdentityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class IdentityController extends Controller
{
    public $identityService;

    public function __construct()
    {
        $this->identityService = new IdentityService();
    }

    public function generate()
    {
        $user = Auth::user();

        if (!empty($user->profile['profile_address']) && $user->profile['profile_address'] !== 'pending') {
            return redirect()->route('rep.dashboard')->with('info', 'You have already generated your identity.');
        }
        
        $nodeScriptPath = base_path('node-scripts/mvpw-utilities/utility.js');
        $bigintsJson = exec("node {$nodeScriptPath} generateBigints");
        $bigints = json_decode($bigintsJson, true);
        $ssk1 = $bigints['ssk1'];
        $ssk2 = $bigints['ssk2'];

        $poseidonHash = exec("node {$nodeScriptPath} generatePsk {$ssk1} {$ssk2}");
        $walletHash = exec("node {$nodeScriptPath} generateH0 {$user->wallet_address} {$poseidonHash}");

        try {
            $merkleRootTree = app('App\Services\IdentityService')->getInitialMerkleRootTree($walletHash);
        } catch (\RuntimeException $e) {
            Log::error('Failed to get merkle root tree', ['error' => $e->getMessage(), 'user_id' => $user->id]);
            return back()->with('error', 'Identity service is temporarily unavailable. Please try again in a few moments.');
        }

        return Inertia::render('RepScore/GenerateIdentity', [
            'title' => 'Generate Identity',
            'merkleRootTree' => $merkleRootTree,
            'h0' => $walletHash,
            'psk' => $poseidonHash,
            'ssk1' => $ssk1,
            'ssk2' => $ssk2,
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $user->update([
            'profile->profile_address' => $request->input('profile_address'),
            'identity_network' => 'mainnet'
        ]);
        return redirect()->route('rep.selectRole')->with('success', 'Identity generated successfully.');
    }


    public function verifyAndDeployContract(Request $request)
    {
        $message = $request->input('merkle_root');
        $signature = $request->input('signature');
        $user = $request->input('wallet_address');

        if (!$message || !$signature || !$user) {
            return response()->json(['success' => false, 'error' => 'Missing required fields'], 400);
        }

        Log::info('Verifying and deploying contract', ['message' => $message, 'signature' => $signature, 'user' => $user]);
        // Step 1: Call the external API to verify the signature
        Log::info('Calling verification API to verify signature on:' . config('services.repservices.base_url') . '/signatures/verify-signature');
        $verificationResponse = Http::post(config('services.repservices.base_url')  . '/signatures/verify-signature', [
            'message' => $message,
            'signature' => $signature,
            'user' => $user,
        ]);

        Log::info('Verification response', ['response' => $verificationResponse->json()]);
        if (!$verificationResponse->successful() || !$verificationResponse->json()['success']) {
            return response()->json(['success' => false, 'message' => 'Invalid signature'], 400);
        }

        Log::info('Signature verified successfully.');

        // Step 2: Call Node.js API to deploy the contract
        $deployResponse = Http::post(config('services.repservices.base_url')  . '/contracts/identity-contract-deploy', [
            'userAddress' => $user,
            'initTreeRoot' => $message
        ]);

        Log::info('Contract deployment response', ['response' => $deployResponse->json()]);

        if ($deployResponse->successful() && $deployResponse->json()['success']) {
            $contractAddress = $deployResponse->json()['contractAddress'];
            
            // CRITICAL: Save profile_address immediately after successful deployment!
            // This prevents data loss if subsequent API calls fail
            $authUser = Auth::user();
            if ($authUser) {
                $authUser->update([
                    'profile->profile_address' => $contractAddress,
                    'identity_network' => 'mainnet'
                ]);
                Log::info('Profile address saved immediately after deployment', [
                    'user_id' => $authUser->id,
                    'contract_address' => $contractAddress
                ]);
            }
            
            return response()->json(['success' => true, 'contractAddress' => $contractAddress]);
        } else {
            Log::error('Contract deployment failed.', ['response' => $deployResponse->json()]);
            if($deployResponse->json()['message'] == 'Contract deployment failed: User address has already deployed their profile.') {
                $response = Http::get(config('services.mvp.base_url')  . '/identity/'. $user);
                Log::info('Querying MVPW API for profile address' . config('services.mvp.base_url')  . '/identity/'. $user);
                Log::info('Response from MVPW API', ['response' => $response->json()]);
                if($response->successful() && !empty($response->json()['profile_address'])) {
                    $existingAddress = $response->json()['profile_address'];
                    
                    // Save the existing address immediately
                    $authUser = Auth::user();
                    if ($authUser) {
                        $authUser->update([
                            'profile->profile_address' => $existingAddress,
                            'identity_network' => 'mainnet'
                        ]);
                        Log::info('Existing profile address saved', [
                            'user_id' => $authUser->id,
                            'contract_address' => $existingAddress
                        ]);
                    }
                    
                    return response()->json(['success' => true, 'contractAddress' => $existingAddress]);
                } else {
                    // MVPW doesn't have the address - try to get it from rep-score-services
                    Log::info('MVPW 404, trying rep-score-services lookup', ['user' => $user]);
                    
                    $lookupResponse = Http::post(config('services.repservices.base_url') . '/contracts/lookup-deployed', [
                        'userAddress' => $user
                    ]);
                    
                    if ($lookupResponse->successful() && !empty($lookupResponse->json()['contractAddress'])) {
                        $existingAddress = $lookupResponse->json()['contractAddress'];
                        
                        $authUser = Auth::user();
                        if ($authUser) {
                            $authUser->update([
                                'profile->profile_address' => $existingAddress,
                                'identity_network' => 'mainnet'
                            ]);
                            Log::info('Profile address recovered from blockchain', [
                                'user_id' => $authUser->id,
                                'contract_address' => $existingAddress
                            ]);
                        }
                        
                        return response()->json(['success' => true, 'contractAddress' => $existingAddress]);
                    }
                    
                    Log::error('Could not find deployed address for user', ['user' => $user]);
                    return response()->json(['success' => false, 'message' => 'Deployment failed. Profile already deployed but address not found. Please contact support.'], 500);
                }
            }
            return response()->json(['success' => false, 'message' => 'Deployment failed.'], 500);
        }
    }

    public function registerProfile(Request $request)
    {
        $user = Auth::user();
        $profileAddress = $request->payload['profile_address'] ?? null;
        
        // Save profile_address locally FIRST (this is the blockchain address)
        if ($profileAddress && $profileAddress !== 'pending') {
            $user->update([
                'profile->profile_address' => $profileAddress,
                'identity_network' => 'mainnet'
            ]);
        }
        
        // Try to register with remote MVPW
        try {
            $response = $this->identityService->registerIdentity($request->payload);

            if ($response instanceof \Illuminate\Http\JsonResponse && $response->status() !== 200) {
                throw new \RuntimeException('Non-200 from remote');
            }

            return $response;
        } catch (\Throwable $e) {
            // DON'T reset profile_address - the blockchain address is valid!
            Log::warning('Remote identity registration failed, keeping local profile_address', [
                'user_id' => $user->id,
                'profile_address' => $profileAddress,
                'error' => $e->getMessage()
            ]);

            \Illuminate\Support\Facades\DB::table('identity_requests')->insert([
                'user_id' => $user->id,
                'wallet_address' => $request->payload['wallet_address'] ?? $user->wallet_address,
                'payload' => json_encode($request->payload ?? []),
                'status' => 'pending',
                'attempts' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json(['success' => true, 'deferred' => true]);
        }
    }

    public function updateUser(Request $request)
    {

        $user = Auth::user();
        // Normal flow: try to update remote, otherwise mark as pending and insert raw request
        try {
            $updateData = [
                'profile->profile_address' => $request->payload['profile_address']
            ];
            
            // Set identity_network to mainnet for new registrations
            if (isset($request->payload['identity_network'])) {
                $updateData['identity_network'] = $request->payload['identity_network'];
            } else {
                $updateData['identity_network'] = 'mainnet';
            }
            
            $user->update($updateData);
            $response = $this->identityService->updateUser($request->address, $request->payload);

            if ($response instanceof \Illuminate\Http\JsonResponse && $response->status() !== 200) {
                throw new \RuntimeException('Non-200 from remote');
            }

            return $response;
        } catch (\Throwable $e) {
            // DON'T reset profile_address to pending - keep the valid address!
            // Just queue the remote sync for later
            Log::warning('Remote identity update failed, keeping local profile_address', [
                'user_id' => $user->id,
                'profile_address' => $request->payload['profile_address'] ?? null,
                'error' => $e->getMessage()
            ]);

            \Illuminate\Support\Facades\DB::table('identity_requests')->insert([
                'user_id' => $user->id,
                'wallet_address' => $request->address ?? $user->wallet_address,
                'payload' => json_encode($request->payload ?? []),
                'status' => 'pending',
                'attempts' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json(['success' => true, 'deferred' => true]);
        }
    }
}
