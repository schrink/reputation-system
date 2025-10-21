<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Services\LocalReputationScoreService;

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
        // Log::info('Starting reputation:calculate-scores command.');

        $startTime = microtime(true);
        $scoreService = app(LocalReputationScoreService::class);

        // Process all relevant users (include 'incomplete' as well). Use AFNS presence as eligibility.
        User::notBanned()->whereNotNull('afns')
            ->chunkById(200, function ($users) use ($scoreService) {
                foreach ($users as $user) {
                    // Use the centralized method that calculates and persists total_score
                    // This ensures consistency with the scoring logic used everywhere else
                    $scoreService->refreshAndPersistUserTotalScore($user->id);
                }
                $this->output->write('.'); // Progress indicator
            });

        $executionTime = round(microtime(true) - $startTime, 2);
        $this->info("\nReputation score calculation completed in {$executionTime} seconds.");
        // Log::info("reputation:calculate-scores command finished. Execution time: {$executionTime} seconds.");
    }
}
