<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\LocalReputationScoreService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class ReconcileReputationScores implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userId;
    protected $threshold;

    /**
     * Create a new job instance.
     *
     * @param int|null $userId - If provided, only check this user. If null, check all users.
     * @param float $threshold - Difference threshold to consider as discrepancy (default 0.1)
     */
    public function __construct($userId = null, $threshold = 0.1)
    {
        $this->userId = $userId;
        $this->threshold = $threshold;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $localScoreService = app(LocalReputationScoreService::class);
        $discrepancies = [];

        if ($this->userId) {
            // Check specific user
            $user = User::find($this->userId);
            if ($user && $user->wallet_address && $user->wallet_address !== 'Not connected') {
                $discrepancy = $this->compareUserScores($user, $localScoreService);
                if ($discrepancy) {
                    $discrepancies[] = $discrepancy;
                }
            }
        } else {
            // Check all users with wallet addresses
            $users = User::whereNotNull('wallet_address')
                ->where('wallet_address', '!=', 'Not connected')
                ->get();

            foreach ($users as $user) {
                $discrepancy = $this->compareUserScores($user, $localScoreService);
                if ($discrepancy) {
                    $discrepancies[] = $discrepancy;
                }

                // Process in batches to avoid memory issues
                if (count($discrepancies) > 0 && count($discrepancies) % 50 === 0) {
                    $this->reportDiscrepancies($discrepancies);
                    $discrepancies = []; // Reset array
                }
            }
        }

        // Report any remaining discrepancies
        if (!empty($discrepancies)) {
            $this->reportDiscrepancies($discrepancies);
        }

        // Log::info('Reputation score reconciliation completed', [
        //     'user_id' => $this->userId,
        //     'discrepancies_found' => count($discrepancies)
        // ]);
    }

    /**
     * Compare scores for a single user
     *
     * @param User $user
     * @param LocalReputationScoreService $localScoreService
     * @return array|null
     */
    private function compareUserScores(User $user, LocalReputationScoreService $localScoreService): ?array
    {
        try {
            // Get local scores
            $localScores = $localScoreService->getUserScores($user->id);
            
            // Get API scores
            $apiScores = User::fetchScoresForSingleUser($user->wallet_address);
            
            if ($apiScores === null) {
                Log::warning('Failed to fetch API scores for user', [
                    'user_id' => $user->id,
                    'wallet_address' => $user->wallet_address
                ]);
                return null;
            }

            // Compare scores
            $categoryDiscrepancies = [];
            foreach ([1, 2, 3] as $categoryId) { // Citizen, Mason, Sentinel
                $localScore = $localScores[$categoryId] ?? 1.0;
                $apiScore = $apiScores[$categoryId] ?? 1.0;
                
                $difference = abs($localScore - $apiScore);
                
                if ($difference > $this->threshold) {
                    $categoryDiscrepancies[] = [
                        'category_id' => $categoryId,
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
                    'discrepancies' => $categoryDiscrepancies,
                    'checked_at' => Carbon::now()->toISOString()
                ];
            }

        } catch (\Exception $e) {
            Log::error('Error comparing scores for user', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }

        return null;
    }

    /**
     * Report discrepancies via logs and optionally email
     *
     * @param array $discrepancies
     */
    private function reportDiscrepancies(array $discrepancies): void
    {
        $report = [
            'timestamp' => Carbon::now()->toISOString(),
            'total_discrepancies' => count($discrepancies),
            'threshold' => $this->threshold,
            'discrepancies' => $discrepancies
        ];

        // Log detailed report
        Log::warning('Reputation score discrepancies detected', $report);

        // Store in a file for later analysis
        $filename = 'reputation_discrepancies_' . Carbon::now()->format('Y-m-d_H-i-s') . '.json';
        $filepath = storage_path('logs/' . $filename);
        
        file_put_contents($filepath, json_encode($report, JSON_PRETTY_PRINT));
        
        Log::info('Discrepancy report saved to file', ['filepath' => $filepath]);

        // TODO: Optionally send email notification to admins
        // This would depend on your notification setup
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Reputation score reconciliation failed', [
            'user_id' => $this->userId,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);
    }
} 