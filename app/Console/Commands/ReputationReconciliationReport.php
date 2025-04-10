<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB; // Added for raw query

class ReputationReconciliationReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reputation:report {--user= : Run the report for a specific user ID.}'; // Added user option

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Compares local reputation scores with the external MVP API and reports discrepancies.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting Reputation Reconciliation Report...');

        $userId = $this->option('user');
        $query = User::query()->whereNotNull('wallet_address');

        if ($userId) {
            $query->where('id', $userId);
            $this->info("Running report for specific user ID: {$userId}");
        } else {
            $this->info('Running report for all users with wallet addresses.');
        }

        $users = $query->get();

        if ($users->isEmpty()) {
            $this->warn('No users with wallet addresses found' . ($userId ? " for ID {$userId}" : '') . '.');
            return Command::SUCCESS;
        }

        $mismatches = 0;
        $apiErrors = 0;
        $processedUsers = 0;
        $processedActivities = 0;

        // Get MVP API config
        $apiKey = config('services.mvp.api_key');
        $baseUrl = config('services.mvp.base_url');

        if (!$apiKey || !$baseUrl) {
            $this->error('MVP API Key or Base URL is not configured in services.php. Aborting.');
            return Command::FAILURE;
        }

        foreach ($users as $user) {
            $processedUsers++;
            $walletAddress = $user->wallet_address;
            $this->line("\nProcessing User ID: {$user->id}, Wallet: {$walletAddress}");

            // --- 1. Fetch Local Scores (Latest weighted_score per activity for the user) ---
            // We need the log entry with the highest total_points for each activity,
            // as that represents the state when the "current" score was calculated.
             $localScores = QuestActivityLog::select(
                'activity_id',
                'weighted_score',
                'total_points',
                'score',
                'reputation_score_category_id',
                'quest_id',
                'source',
                'created_at'
                )
                ->where('user_id', $user->id)
                ->whereIn('id', function ($query) use ($user) {
                    $query->select(DB::raw('MAX(id)')) // Use MAX(id) as proxy for latest if timestamps are equal
                        ->from('quest_activity_logs')
                        ->where('user_id', $user->id)
                        ->groupBy('activity_id');
                        // Ordering by total_points DESC and taking the first one per group
                        // can be complex with Eloquent group by. A subquery selecting the MAX(id)
                        // for each user/activity group is often more reliable.
                })
                ->with('activity:id,identifier') // Eager load activity identifier
                ->get()
                ->keyBy('activity.identifier'); // Key by activity identifier for easy lookup


            if ($localScores->isEmpty()) {
                $this->line("  No local activity logs found for this user.");
                // Continue to next user, but check API if it has orphaned scores
            } else {
                 $this->line("  Found {$localScores->count()} unique local activity scores.");
            }


            // --- 2. Fetch MVP API Scores ---
            // IMPORTANT: This assumes a GET endpoint exists at /score/{walletAddress}
            // returning data like: { "scores": [ {"activityId": "...", "score": ...}, ... ] }
            // Adjust the endpoint and response parsing if the actual API differs.
            $apiUrl = rtrim($baseUrl, '/') . '/score/' . $walletAddress; // Assumed endpoint
             try {
                $response = Http::withHeaders([
                    'X-API-KEY' => $apiKey,
                    'Accept' => 'application/json',
                ])->get($apiUrl);

                if (!$response->successful()) {
                    $this->error("  Failed to fetch scores from MVP API for {$walletAddress}. Status: {$response->status()}");
                    Log::error("MVP API Error for {$walletAddress}", [
                        'status' => $response->status(),
                        'body' => $response->body(),
                        'url' => $apiUrl
                    ]);
                    $apiErrors++;
                    continue; // Skip comparison for this user
                }

                $apiResponse = $response->json();

                // Adjust this based on the *actual* API response structure
                $apiScoresData = $apiResponse['scores'] ?? null; // Assuming the scores are nested under a 'scores' key

                if ($apiScoresData === null) {
                    $this->error("  MVP API response for {$walletAddress} did not contain expected 'scores' data.");
                     Log::error("MVP API Unexpected Response for {$walletAddress}", [
                        'status' => $response->status(),
                        'body' => $apiResponse, // Log the actual response
                        'url' => $apiUrl
                    ]);
                    $apiErrors++;
                    continue; // Skip comparison for this user
                }

                if (empty($apiScoresData)) {
                    $this->line("  No scores found on MVP API for {$walletAddress}.");
                    // If local scores exist but API has none, report these as discrepancies
                    if ($localScores->isNotEmpty()) {
                         $this->warn("  Discrepancy: Local scores exist, but API has none for {$walletAddress}.");
                         foreach($localScores as $identifier => $local) {
                             $this->line("    - Activity '{$identifier}': Local score = {$local->weighted_score} (MISSING IN API)");
                             $mismatches++;
                             $processedActivities++;
                         }
                    }
                    continue; // Move to the next user
                }


                $apiScores = collect($apiScoresData)->keyBy('activityId'); // Key by activityId for easy lookup
                $this->line("  Found {$apiScores->count()} scores on MVP API.");


                // --- 3. Compare and Report ---
                $allActivityIdentifiers = $localScores->keys()->merge($apiScores->keys())->unique();

                foreach ($allActivityIdentifiers as $identifier) {
                     $processedActivities++;
                    $local = $localScores->get($identifier);
                    $remote = $apiScores->get($identifier);

                    $localScore = $local ? (float) $local->weighted_score : null;
                    $remoteScore = $remote ? (float) ($remote['score'] ?? null) : null; // Access score from array

                    if ($local && !$remote) {
                        $this->warn("  - Activity '{$identifier}': Local score = {$localScore} (MISSING IN API)");
                        $mismatches++;
                    } elseif (!$local && $remote) {
                        $this->warn("  - Activity '{$identifier}': API score = {$remoteScore} (MISSING LOCALLY - possible orphan?)");
                        $mismatches++; // Count as mismatch
                    } elseif ($local && $remote) {
                        // Compare with a small tolerance for floating point differences
                        if (abs($localScore - $remoteScore) > 0.000001) {
                             $this->warn("  - Activity '{$identifier}': MISMATCH! Local = {$localScore}, API = {$remoteScore}");
                            $mismatches++;
                        } else {
                           // $this->info("  - Activity '{$identifier}': OK (Local = {$localScore}, API = {$remoteScore})");
                           // Optionally hide OK messages for cleaner report
                        }
                    }
                     // else: !$local && !$remote - this case shouldn't happen with the merged keys logic
                }


            } catch (\Illuminate\Http\Client\RequestException $e) {
                $this->error("  HTTP Request Exception when calling MVP API for {$walletAddress}: " . $e->getMessage());
                Log::error("MVP API Request Exception for {$walletAddress}", ['exception' => $e, 'url' => $apiUrl]);
                $apiErrors++;
                continue; // Skip comparison for this user
            } catch (\Exception $e) {
                $this->error("  An unexpected error occurred while processing user {$user->id}: " . $e->getMessage());
                 Log::error("Unexpected error in ReputationReconciliationReport for user {$user->id}", ['exception' => $e]);
                 // Decide if you want to count this as an API error or a general processing error
                 $apiErrors++; // Or introduce a new counter
                continue;
            }
        }

        $this->info("\n--- Report Summary ---");
        $this->info("Processed Users: {$processedUsers}");
        $this->info("Processed Activities (Total Checks): {$processedActivities}");
        $this->warn("Total Mismatches Found: {$mismatches}");
        $this->error("API Fetch Errors: {$apiErrors}");
        $this->info('Reputation Reconciliation Report Finished.');

        return $mismatches > 0 || $apiErrors > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
