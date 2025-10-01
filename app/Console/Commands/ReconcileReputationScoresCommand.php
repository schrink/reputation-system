<?php

namespace App\Console\Commands;

use App\Jobs\ReconcileReputationScores;
use App\Models\User;
use App\Services\LocalReputationScoreService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcileReputationScoresCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reputation:reconcile 
                            {--user= : Specific user ID to check}
                            {--afns= : Specific user AFNS to check}
                            {--threshold=0.1 : Difference threshold to consider as discrepancy}
                            {--queue : Run in background queue}
                            {--detailed : Show detailed per-category breakdown}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Compare local reputation scores with external MVP API and report discrepancies';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $userId = null;
        $threshold = (float) $this->option('threshold');
        
        // Handle user selection
        if ($this->option('user')) {
            $userId = (int) $this->option('user');
            $user = User::find($userId);
            if (!$user) {
                $this->error("User with ID {$userId} not found.");
                return 1;
            }
            $this->info("Checking user: {$user->afns} (ID: {$userId})");
        } elseif ($this->option('afns')) {
            $afns = $this->option('afns');
            $user = User::where('afns', $afns)->first();
            if (!$user) {
                $this->error("User with AFNS '{$afns}' not found.");
                return 1;
            }
            $userId = $user->id;
            $this->info("Checking user: {$afns} (ID: {$userId})");
        } else {
            $this->info("Checking all users with wallet addresses...");
        }

        $this->info("Using threshold: {$threshold}");

        if ($this->option('queue')) {
            // Run in background queue
            ReconcileReputationScores::dispatch($userId, $threshold)->onQueue('reconciliation');
            $this->info('Reconciliation job dispatched to queue.');
        } else {
            // Run synchronously
            $this->info('Running reconciliation synchronously...');
            $this->runSynchronously($userId, $threshold);
        }

        return 0;
    }

    /**
     * Run the reconciliation synchronously with progress feedback
     *
     * @param int|null $userId
     * @param float $threshold
     */
    private function runSynchronously($userId, $threshold): void
    {
        $localScoreService = app(LocalReputationScoreService::class);
        $discrepancies = [];

        if ($userId) {
            // Check specific user
            $user = User::find($userId);
            if ($user && $user->wallet_address && $user->wallet_address !== 'Not connected') {
                $this->info("Checking user: {$user->afns}...");
                $discrepancy = $this->compareUserScores($user, $localScoreService, $threshold);
                if ($discrepancy) {
                    $discrepancies[] = $discrepancy;
                    $this->displayDiscrepancy($discrepancy);
                } else {
                    $this->info("✓ No discrepancies found for user {$user->afns}");
                }
            } else {
                $this->warn("User has no valid wallet address, skipping.");
            }
        } else {
            // Check all users with wallet addresses
            $users = User::whereNotNull('wallet_address')
                ->where('wallet_address', '!=', 'Not connected')
                ->get();

            $this->info("Found {$users->count()} users to check...");
            $progressBar = $this->output->createProgressBar($users->count());
            
            foreach ($users as $user) {
                $discrepancy = $this->compareUserScores($user, $localScoreService, $threshold);
                if ($discrepancy) {
                    $discrepancies[] = $discrepancy;
                }
                $progressBar->advance();
            }
            
            $progressBar->finish();
            $this->newLine();
        }

        // Display summary
        $this->newLine();
        $this->info("=== RECONCILIATION SUMMARY ===");
        $this->info("Total discrepancies found: " . count($discrepancies));
        
        if (!empty($discrepancies)) {
            $this->warn("Discrepancies detected! Check logs for detailed report.");
            
            foreach ($discrepancies as $discrepancy) {
                $this->displayDiscrepancy($discrepancy);
            }
        } else {
            $this->info("✓ All scores are in sync!");
        }
    }

    /**
     * Compare scores for a single user (same logic as in the job)
     */
    private function compareUserScores(User $user, LocalReputationScoreService $localScoreService, float $threshold): ?array
    {
        try {
            // Get local scores
            $localScores = $localScoreService->getUserScores($user->id);
            
            // Get API scores
            $apiScores = User::fetchScoresForSingleUser($user->wallet_address);
            
            if ($apiScores === null) {
                $this->warn("Failed to fetch API scores for user {$user->afns}");
                return null;
            }

            // Compare scores
            $categoryDiscrepancies = [];
            $categoryNames = [1 => 'Citizen', 2 => 'Mason', 3 => 'Sentinel'];
            
            foreach ([1, 2, 3] as $categoryId) {
                $localScore = $localScores[$categoryId] ?? 1.0;
                $apiScore = $apiScores[$categoryId] ?? 1.0;
                
                $difference = abs($localScore - $apiScore);
                
                if ($difference > $threshold) {
                    $categoryDiscrepancies[] = [
                        'category_id' => $categoryId,
                        'category_name' => $categoryNames[$categoryId],
                        'local_score' => $localScore,
                        'api_score' => $apiScore,
                        'difference' => $difference
                    ];
                }
            }

            if (!empty($categoryDiscrepancies)) {
                return [
                    'user_id' => $user->id,
                    'afns' => $user->afns,
                    'wallet_address' => $user->wallet_address,
                    'discrepancies' => $categoryDiscrepancies
                ];
            }

        } catch (\Exception $e) {
            $this->error("Error checking user {$user->afns}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Display a discrepancy in a readable format
     */
    private function displayDiscrepancy(array $discrepancy): void
    {
        $this->newLine();
        $this->warn("⚠️  DISCREPANCY: {$discrepancy['afns']} (ID: {$discrepancy['user_id']})");
        
        foreach ($discrepancy['discrepancies'] as $cat) {
            $this->line(sprintf(
                "   %s: Local=%.6f | API=%.6f | Diff=%.6f",
                $cat['category_name'],
                $cat['local_score'],
                $cat['api_score'],
                $cat['difference']
            ));
        }
    }
} 