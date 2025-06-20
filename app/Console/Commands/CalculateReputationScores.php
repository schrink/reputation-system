<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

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

        // Process users in chunks to manage memory usage
        User::whereNotNull('afns')
            ->select('id', 'name', 'afns', 'profile') // Select only necessary columns
            ->chunkById(200, function ($users) {
                foreach ($users as $user) {
                    $scores = $user->getReputationScores();
                    $totalScore = count($scores) > 0 ? array_sum($scores) / count($scores) : 0;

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
