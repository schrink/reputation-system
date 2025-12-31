<?php

namespace App\Services;

use App\Models\QuestActivity;
use App\Models\ReputationScoreCategory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class IdentityService
{
    protected $apiBaseUrl;
    protected $apiKey;

    public function __construct()
    {
        $this->apiBaseUrl = config('services.mvp.base_url');
        $this->apiKey = config('services.mvp.api_key');
    }

    /**
     * Check if identity exists for a wallet address.
     */
    public function checkIdentityExists($walletAddress)
    {
        $response = Http::withHeaders([
            'X-API-KEY' => $this->apiKey,
        ])->withoutVerifying()->get("{$this->apiBaseUrl}/identity/getUser", [
            'wallet_address' => $walletAddress,
        ]);

        $response->status() === 200 ? $exists = true : $exists = false;

        return $exists;
    }

    /**
     * Update the user's handle (AFNS).
     */
    public function updateHandle($walletAddress, $newHandle)
    {
        $response = Http::withHeaders([
            'X-API-KEY' => $this->apiKey,
        ])->withoutVerifying()->put("{$this->apiBaseUrl}/identity/updateUser", [
            'wallet_address' => $walletAddress,
            'handle' => $newHandle,
        ]);

        return $response->json();
    }

    /**
     * Get Merkle root for identity creation.
     */
    public function getInitialMerkleRootTree($walletHash)
    {
        //The hash needs to be poseidon2([poseidon1([addresss]), poseidon2([ssk1, ssk2])]).
        $lastError = null;
        
        // Try up to 3 times with increasing delays
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                // Use direct IP to bypass Cloudflare SSL issues
                $directUrl = config('services.mvp.direct_url', $this->apiBaseUrl);
                $response = Http::withHeaders([
                    'X-API-KEY' => $this->apiKey,
                    'Host' => 'rs-api.testnet.apexfusion.org',
                ])->timeout(20)->get("{$directUrl}/identity/merkle-tree/{$walletHash}");
                
                if ($response->successful()) {
                    $data = $response->json();
                    // Validate that root is a valid numeric string
                    if (isset($data['root']) && is_numeric($data['root'])) {
                        return $data;
                    }
                    Log::warning('Merkle tree API returned invalid root', ['data' => $data]);
                } else {
                    Log::warning('Merkle tree API failed', ['attempt' => $attempt, 'status' => $response->status(), 'body' => $response->body()]);
                }
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                Log::warning('Merkle tree API exception', ['attempt' => $attempt, 'error' => $lastError]);
            }
            
            // Wait before retry (1s, 2s, 3s)
            if ($attempt < 3) {
                sleep($attempt);
            }
        }
        
        // All attempts failed - throw exception so user sees error
        Log::error('Merkle tree API failed after 3 attempts', ['walletHash' => $walletHash, 'lastError' => $lastError]);
        throw new \RuntimeException('Identity service temporarily unavailable. Please try again in a few moments.');
    }

    /**
     * Register the deployed contract address.
     */
    public function registerIdentity($payload)
    {
        $response = Http::withHeaders([
            'X-API-KEY' => $this->apiKey,
        ])->withoutVerifying()->post("{$this->apiBaseUrl}/identity/register", $payload);

        Log::info($payload);

        if ($response->successful()) {
            Log::info($response->json());
            return $response->json();  // Return response if successful
        } else {
            // Handle error if not successful, log the error details
            Log::error("API Error: " . $response->status() . " - " . $response->body());
            return response()->json(['error' => 'Registration failed', 'details' => $response->body()], $response->status());
        }
    }


    public function updateUser($wallet, $payload)
    {
        $response = Http::withHeaders([
            'X-API-KEY' => $this->apiKey,
        ])->withoutVerifying()->patch("{$this->apiBaseUrl}/identity/{$wallet}", $payload);

        Log::info($payload);
        if ($response->successful()) {
            Log::info($response->json());
            return $response->json();  // Return response if successful
        } else {
            // Handle error if not successful, log the error details
            Log::error("API Error: " . $response->status() . " - " . $response->body());
            return response()->json(['error' => 'User profile update failed', 'details' => $response->body()], $response->status());
        }
    }


    /**
     * Generate cryptographic parameters and Merkle root.
     */
    public function prepareContractDeployment($walletAddress)
    {
        $nodeScriptPath = base_path('node-scripts/mvpw-utilities/utility.js');

        // Generate ssk1 and ssk2 using Node.js script
        $bigintsJson = exec("node {$nodeScriptPath} generateBigints");
        $bigints = json_decode($bigintsJson, true);
        $ssk1 = $bigints['ssk1'];
        $ssk2 = $bigints['ssk2'];

        // Hash the wallet address with ssk2 using Node.js script
        $walletHash = exec("node {$nodeScriptPath} generateH0 {$walletAddress} {$ssk2}");

        // Get initial Merkle root tree
        $merkleRoot = $this->getInitialMerkleRootTree($walletHash, $ssk2);
        $root = $merkleRoot['root'];

        return [
            'ssk1' => $ssk1,
            'ssk2' => $ssk2,
            'root' => $root,
        ];
    }

    /**
     * Encrypt sensitive data.
     */
    public function encryptData($data)
    {
        return Crypt::encrypt($data);
    }


    public function syncAddQuestActivity($activity)
    {
        return DB::transaction(function () use ($activity) {
            $data = $this->transformQuestActivityData($activity);
            $category = ReputationScoreCategory::find($activity->reputation_score_category_id);

            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->withoutVerifying()->post("{$this->apiBaseUrl}/category/activity/{$category->identifier}", $data);

            if (!$response->successful()) {
                Log::error("API sync failed: " . $response->body());
                throw new \Illuminate\Http\Client\RequestException($response);
            }

            // Save the identifier from the response in the local database without firing events
            $responseData = $response->json();
            $activity->identifier = $responseData['id'];
            $activity->saveQuietly();

            Log::info("QuestActivity added and synced successfully.");
            return $responseData;
        });
    }

    public function syncUpdateQuestActivity($activity)
    {
        return DB::transaction(function () use ($activity) {
            $data = $this->transformQuestActivityData($activity);

            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->withoutVerifying()->patch("{$this->apiBaseUrl}/category/activity/{$activity->identifier}", $data);

            if (!$response->successful()) {
                Log::error("QuestActivity update failed: " . $response->body());
                throw new \Exception("QuestActivity update sync failed");
            }

            // Save locally without triggering events
            $activity->fill($data);
            $activity->saveQuietly();

            Log::info("QuestActivity updated and synced successfully.");

            return $response->json();
        });
    }

    public function syncDeleteQuestActivity($activity)
    {
        return DB::transaction(function () use ($activity) {
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->withoutVerifying()->delete("{$this->apiBaseUrl}/category/activity/{$activity->identifier}");

            if (!$response->successful()) {
                Log::error("QuestActivity deletion failed: " . $response->body());
                throw new \Exception("QuestActivity delete sync failed");
            }

            // Delete locally without triggering events
            $activity->deleteQuietly();

            Log::info("QuestActivity deleted successfully from local and remote.");

            return $response->json();
        });
    }

    private function transformQuestActivityData($activity)
    {

        return [
            'name' => $activity['name'],
            'coef' => (float)$activity['weight'] ?? 0,
            'description' => '',
            'expirationDate' => now()->utc()->format('Y-m-d\TH:i:s.v\Z'),
        ];
    }

    /**
     * Sync a ReputationScoreCategory with the MVP API when it's associated with a Partner
     *
     * @param \App\Models\ReputationScoreCategory $category
     * @return array|\Illuminate\Http\JsonResponse
     */
    public function syncReputationScoreCategory($category)
    {
        return DB::transaction(function () use ($category) {
            $data = [
                'name' => $category->name,
                'description' => $category->description ?? '',
                'partnerId' => $category->apex_user_id,
            ];

            // Only include identifier if it's already set
            if (!empty($category->identifier)) {
                $data['identifier'] = $category->identifier;
            }

            // Try to update or create the category in the MVP API
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->withoutVerifying()->post("{$this->apiBaseUrl}/category", $data);

            if (!$response->successful()) {
                Log::error("API category sync failed: " . $response->body(), [
                    'category_id' => $category->id,
                    'partner_id' => $category->partner_id,
                    'apex_user_id' => $category->apex_user_id
                ]);

                // Don't throw exception as it would break Nova form submission
                // Just log the error and continue
                return ['error' => $response->body()];
            }

            // Save the identifier from the response without triggering events
            $responseData = $response->json();
            if (isset($responseData['id']) && $responseData['id']) {
                $category->identifier = $responseData['id'];
                $category->saveQuietly();
            }

            Log::info("Partner category synced successfully with MVP API", [
                'category_id' => $category->id,
                'partner_id' => $category->partner_id,
                'apex_user_id' => $category->apex_user_id,
                'identifier' => $category->identifier
            ]);

            return $responseData;
        });
    }
}
