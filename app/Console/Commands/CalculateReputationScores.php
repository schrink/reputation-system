<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\ReputationScoreCategory;

class CalculateReputationScores extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reputation:calculate-scores';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculate and cache the total reputation score for all users.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting reputation score calculation for all users...');
        Log::info('Starting reputation:calculate-scores command.');

        $startTime = microtime(true);

        // Determine active categories (first three)
        $activeCategoryIds = ReputationScoreCategory::whereIn('id', [1, 2, 3])->pluck('id')->toArray();

        // Process users with wallet or social accounts only (using indexed account_type column)
        User::whereIn('account_type', ['wallet', 'social'])
            ->chunkById(200, function ($users) use ($activeCategoryIds) {
                foreach ($users as $user) {
                    $scores = $user->getReputationScores();

                    // Limit to active categories only
                    $activeScores = array_intersect_key($scores, array_flip($activeCategoryIds));
                    $totalScore = count($activeScores) > 0 ? array_sum($activeScores) / count($activeScores) : 0;

                    $user->update([
                        'total_score' => $totalScore,
                        'scores_cached_at' => now(),
                    ]);
                }
                $this->output->write('.'); // Progress indicator
            });

        $executionTime = round(microtime(true) - $startTime, 2);
        $this->info("\nReputation score calculation completed in {$executionTime} seconds.");
        Log::info("reputation:calculate-scores command finished. Execution time: {$executionTime} seconds.");
    }
}
