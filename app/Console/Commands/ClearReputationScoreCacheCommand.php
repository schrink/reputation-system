<?php

namespace App\Console\Commands;

use App\Services\LocalReputationScoreService;
use Illuminate\Console\Command;

class ClearReputationScoreCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reputation:clear-cache {--user= : Clear cache for specific user ID only}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear reputation score caches';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $localScoreService = app(LocalReputationScoreService::class);
        
        if ($this->option('user')) {
            $userId = (int) $this->option('user');
            $cacheKey = "local_reputation_scores_user_{$userId}";
            cache()->forget($cacheKey);
            cache()->forget($cacheKey . '_timestamp');
            
            $this->info("Cleared reputation score cache for user ID: {$userId}");
        } else {
            $localScoreService->clearCache();
            $this->info("Cleared all reputation score caches");
        }

        return 0;
    }
} 