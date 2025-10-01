<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\LocalReputationScoreService;
use Illuminate\Console\Command;

class TestSingleUserScore extends Command
{
    protected $signature = 'reputation:test-single-user-score {userId}';
    protected $description = 'Test score calculation for a single user';

    public function handle()
    {
        $userId = $this->argument('userId');
        $user = User::find($userId);
        
        if (!$user) {
            $this->error("User {$userId} not found");
            return;
        }
        
        $this->info("Testing score calculation for user: {$user->name} (ID: {$userId})");
        
        // Show current total_score from database
        $this->info("Current total_score in DB: " . ($user->total_score ?? 'NULL'));
        
        // Get scores using LocalReputationScoreService
        $scoreService = app(LocalReputationScoreService::class);
        $scores = $scoreService->getUserScores($userId, true); // Force refresh
        
        $this->info("Individual category scores:");
        foreach ($scores as $categoryId => $score) {
            $this->line("  Category {$categoryId}: " . number_format($score, 6));
        }
        
        // Calculate average of active categories (1, 2, 3)
        $activeCategoryIds = [1, 2, 3];
        $activeScores = array_intersect_key($scores, array_flip($activeCategoryIds));
        $averageScore = count($activeScores) > 0 ? array_sum($activeScores) / count($activeScores) : 0.0;
        
        $this->info("Calculated average score (categories 1,2,3): " . number_format($averageScore, 6));
        
        // Now persist it
        $this->info("Persisting to database...");
        $scoreService->refreshAndPersistUserTotalScore($userId);
        
        // Reload user and show new total_score
        $user->refresh();
        $this->info("New total_score in DB: " . number_format($user->total_score, 6));
        
        $this->info("Done!");
    }
}
