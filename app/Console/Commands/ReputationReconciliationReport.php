<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use App\Models\ReputationScoreCategory; // Import Category model
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB; // Added for raw query
use Illuminate\Support\Collection; // Use Collection for convenience

class ReputationReconciliationReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:report {--user= : Run the report for a specific user ID.} {--afns= : Run the report for a specific user by AFNS name.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Compares local average reputation scores per category with the external MVP API and reports discrepancies.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting Reputation Category Reconciliation Report...');

        $userId = $this->option('user');
        $afnsHandle = $this->option('afns'); // Get AFNS handle option

        // Ensure only one identifier is provided
        if ($userId && $afnsHandle) {
            $this->error('Please provide either --user or --afns, not both.');
            return Command::FAILURE;
        }

        $userQuery = User::query()->whereNotNull('wallet_address');

        $identifierInfo = 'all users with wallet addresses'; // Default info

        if ($userId) {
            $userQuery->where('id', $userId);
            $identifierInfo = "specific user ID: {$userId}";
        } elseif ($afnsHandle) {
             // Assuming the column name is 'afns'.
            $userQuery->where('afns', $afnsHandle);
            $identifierInfo = "specific user by AFNS handle: {$afnsHandle}";
        }

        $this->info("Running report for {$identifierInfo}.");

        // Important: If searching by AFNS, there might be multiple users or none.
        // The current logic gets *all* matching users (usually just one if AFNS is unique).
        // If AFNS is not unique or can be null/empty, consider adding more specific checks.
        $users = $userQuery->get();


        if ($users->isEmpty()) {
            $this->warn('No users with wallet addresses found for the specified criteria (' . $identifierInfo . ').');
            return Command::SUCCESS;
        }

        // If searching by a specific identifier, we might expect only one user.
        // Add a warning if more than one user is found when searching by AFNS/ID.
        if (($userId || $afnsHandle) && $users->count() > 1) {
             $this->warn("Warning: Found {$users->count()} users matching the criteria ({$identifierInfo}). Processing all of them.");
        } elseif (($userId || $afnsHandle) && $users->count() == 1) {
             $this->info("Found user: ID {$users->first()->id}, Wallet: {$users->first()->wallet_address}");
        }


        // Pre-fetch all categories and their activities to optimize queries
        // Assuming ReputationScoreCategory has an 'identifier' field used by the API
        // And a 'questActivities' relationship
        $categories = ReputationScoreCategory::with('questActivities:id,reputation_score_category_id')->get()->keyBy('identifier'); // Key by identifier
        if ($categories->isEmpty()) {
             $this->warn('No Reputation Score Categories found in the database. Cannot proceed.');
             return Command::FAILURE;
        }
         // Create a map of category_id to category_identifier for quick lookup
        $categoryIdToIdentifierMap = $categories->pluck('identifier', 'id');


        $mismatches = 0;
        $apiErrors = 0;
        $processedUsers = 0;
        $processedCategories = 0;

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
            // Only print processing line if running for multiple users or if verbosity is high
             if (!$userId && !$afnsHandle) {
                $this->line("\nProcessing User ID: {$user->id}, Wallet: {$walletAddress}");
             } elseif ($this->output->isVerbose()) { // Show user ID even if only one is processed in verbose mode
                 $this->line("\nProcessing User ID: {$user->id}, Wallet: {$walletAddress}");
             }


            // --- 1. Calculate Local Scores per Category ---
            $localCategoryScores = new Collection();

            // Get all latest logs for this user across all activities once
            $latestUserLogsByActivity = QuestActivityLog::select('activity_id', 'weighted_score')
                 ->where('user_id', $user->id)
                 ->whereIn('id', function ($query) use ($user) {
                     $query->select(DB::raw('MAX(id)'))
                           ->from('quest_activity_logs')
                           ->where('user_id', $user->id)
                           ->groupBy('activity_id');
                 })
                 ->pluck('weighted_score', 'activity_id'); // Get as [activity_id => weighted_score]

            foreach ($categories as $identifier => $category) {
                $activityIdsInCategory = $category->questActivities->pluck('id');

                 if ($activityIdsInCategory->isEmpty()) {
                    // $this->line("  - Category '{$identifier}': No activities defined. Skipping local calculation.");
                    continue; // Skip categories with no activities
                }

                $totalScore = 0;
                $activityCount = $activityIdsInCategory->count();

                foreach ($activityIdsInCategory as $activityId) {
                     // Look up the latest score for this activity from the pre-fetched logs
                    $latestScore = $latestUserLogsByActivity->get($activityId);

                     // Use the score if found, otherwise default to 1 (matching TotalSentinelScore logic)
                     // Consider if '0' or skipping the activity might be more appropriate than '1' if no log exists.
                    $totalScore += $latestScore ?? 1.0; // Default to 1.0 if no log exists for this user/activity
                }

                // Calculate average score for the category
                $averageScore = $activityCount > 0 ? round($totalScore / $activityCount, 8) : 1.0; // Avoid division by zero, default to 1

                $localCategoryScores->put($identifier, $averageScore);
            }

            if ($localCategoryScores->isEmpty()) {
                $this->line("  No local category scores could be calculated for this user (check if categories have activities).");
            } else {
                // Only show count if processing multiple users or verbose
                if (!$userId && !$afnsHandle || $this->output->isVerbose()) {
                     $this->line("  Calculated {$localCategoryScores->count()} local category average scores.");
                 }
            }


            // --- 2. Fetch MVP API Scores (per Category) ---
            // IMPORTANT: This assumes the API endpoint returns category scores.
            // Example response: { "scores": [ {"category": {"id": "..."}, "score": ...}, ... ] }
            $apiUrl = rtrim($baseUrl, '/') . '/score/' . $walletAddress; // Assumed endpoint still uses wallet address
             try {
                $response = Http::withHeaders([
                    'X-API-KEY' => $apiKey,
                    'Accept' => 'application/json',
                ])->get($apiUrl);

                if (!$response->successful()) {
                    $this->error("  Failed to fetch scores from MVP API for {$walletAddress}. Status: {$response->status()}");
                    Log::error("MVP API Error fetching category scores for {$walletAddress}", [
                        'status' => $response->status(), 'body' => $response->body(), 'url' => $apiUrl
                    ]);
                    $apiErrors++;
                    continue; // Skip comparison for this user
                }

                $apiResponse = $response->json();
                // Adjust this based on the *actual* API response structure
                 // Actual structure: { "scores": [ {"category": {"id": "..."}, "score": ...}, ... ] }
                $apiScoresData = $apiResponse['scores'] ?? null;

                 if ($apiScoresData === null) {
                    $this->error("  MVP API response for {$walletAddress} did not contain expected 'scores' data for categories.");
                     Log::error("MVP API Unexpected Category Response for {$walletAddress}", [
                        'status' => $response->status(), 'body' => $apiResponse, 'url' => $apiUrl
                    ]);
                    $apiErrors++;
                    continue;
                }

                if (empty($apiScoresData)) {
                    $this->line("  No category scores found on MVP API for {$walletAddress}.");
                     if ($localCategoryScores->isNotEmpty()) {
                         $this->warn("  Discrepancy: Local category scores exist, but API has none for {$walletAddress}.");
                         foreach($localCategoryScores as $identifier => $localAvg) {
                             $this->line("    - Category '{$identifier}': Local avg score = {$localAvg} (MISSING IN API)");
                             $mismatches++;
                             $processedCategories++; // Count as processed/checked
                         }
                    }
                    continue; // Move to the next user
                }

                // Key API scores by the nested category.id for easy lookup
                // Use collect() helper for robust handling
                $apiScores = collect($apiScoresData)->keyBy(function ($item) {
                    return $item['category']['id'] ?? null; // Extract nested category ID
                })->filter(function ($item, $key) {
                    return $key !== null; // Remove items where category.id was missing
                });

                 // Only show count if processing multiple users or verbose
                 if (!$userId && !$afnsHandle || $this->output->isVerbose()) {
                    $this->line("  Found {$apiScores->count()} category scores on MVP API.");
                 }


                // --- 3. Compare and Report (Category Scores) ---
                $allCategoryIdentifiers = $localCategoryScores->keys()->merge($apiScores->keys())->unique();
                 $userHasMismatch = false; // Track if the current user has any mismatch

                foreach ($allCategoryIdentifiers as $identifier) {
                    // Check if the identifier actually exists in our pre-fetched categories. API might return unknown IDs.
                    if (!$categories->has($identifier)) {
                        $this->warn("  - Category Identifier '{$identifier}' found in API but not defined locally. Skipping comparison.");
                        // Optionally count this as a specific type of mismatch/warning
                        continue;
                    }

                    $processedCategories++;
                    $localAvg = $localCategoryScores->get($identifier); // Calculated local average
                    $remoteData = $apiScores->get($identifier); // API data for this category identifier

                    // Access the score correctly from the API data structure
                    $remoteScore = $remoteData ? (float) ($remoteData['score'] ?? null) : null;

                    if ($localAvg !== null && $remoteScore === null) {
                         $this->warn("  - Category '{$identifier}': Local avg score = {$localAvg} (MISSING IN API)");
                        $mismatches++;
                        $userHasMismatch = true;
                    } elseif ($localAvg === null && $remoteScore !== null) {
                        // This case might mean the category exists but had no activities locally, or some other calculation issue.
                        $this->warn("  - Category '{$identifier}': API score = {$remoteScore} (Not calculated locally - check category activities/logs)");
                        $mismatches++;
                        $userHasMismatch = true;
                    } elseif ($localAvg !== null && $remoteScore !== null) {
                        // Compare averages with tolerance
                        if (abs($localAvg - $remoteScore) > 0.000001) {
                             $this->warn("  - Category '{$identifier}': MISMATCH! Local Avg = {$localAvg}, API = {$remoteScore}");
                            $mismatches++;
                            $userHasMismatch = true;
                        } else {
                           // Only show OK if verbose
                           if ($this->output->isVerbose()) {
                               $this->info("  - Category '{$identifier}': OK (Local Avg = {$localAvg}, API = {$remoteScore})");
                           }
                        }
                    }
                     // else: localAvg is null and remoteScore is null - nothing to compare.
                }
                 // If running for a single user and no mismatches were found for them
                if (($userId || $afnsHandle) && !$userHasMismatch && $users->count() == 1) {
                    $this->info("  No discrepancies found for user {$identifierInfo}.");
                }


            } catch (\Illuminate\Http\Client\RequestException $e) {
                $this->error("  HTTP Request Exception when calling MVP API for {$walletAddress}: " . $e->getMessage());
                Log::error("MVP API Category Request Exception for {$walletAddress}", ['exception' => $e, 'url' => $apiUrl]);
                $apiErrors++;
                 continue;
            } catch (\Exception $e) {
                $this->error("  An unexpected error occurred while processing categories for user {$user->id}: " . $e->getMessage());
                 Log::error("Unexpected error in Category Report for user {$user->id}", ['exception' => $e]);
                 $apiErrors++;
                continue;
            }
        }

        $this->info("\n--- Report Summary ---");
        $this->info("Processed Users: {$processedUsers}");
        $this->info("Processed Category Scores (Total Checks): {$processedCategories}");
        $this->warn("Total Mismatches Found: {$mismatches}");
        $this->error("API Fetch/Processing Errors: {$apiErrors}");
        $this->info('Reputation Category Reconciliation Report Finished.');

        return $mismatches > 0 || $apiErrors > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
