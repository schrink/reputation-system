<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use App\Models\ReputationScoreCategory;
use App\Services\LocalReputationScoreService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class CompareOldVsNewScoring extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reputation:scoring-compare
                            {--user_id=* : Specific user IDs to compare (optional)}
                            {--limit=100 : Maximum number of users to process}
                            {--export=false : Export results to CSV}
                            {--threshold=0.1 : Only show differences greater than this threshold}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Compare old vs new scoring system for all users';

    private LocalReputationScoreService $newScoringService;
    private array $comparisonResults = [];

    public function __construct(LocalReputationScoreService $newScoringService)
    {
        parent::__construct();
        $this->newScoringService = $newScoringService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔄 Starting Old vs New Scoring System Comparison');
        $this->newLine();

        // Get users to process
        $users = $this->getUsers();
        
        if ($users->isEmpty()) {
            $this->error('No users found to process.');
            return;
        }

        $this->info("Processing {$users->count()} users...");
        $this->newLine();

        // Process each user
        $progressBar = $this->output->createProgressBar($users->count());
        $progressBar->start();

        foreach ($users as $user) {
            $this->processUser($user);
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        // Display results
        $this->displaySummary();
        $this->displayDetailedResults();

        // Export if requested
        if ($this->option('export')) {
            $this->exportResults();
        }

        $this->info('✅ Comparison completed!');
    }

    private function getUsers(): Collection
    {
        $query = User::query();

        // Filter by specific user IDs if provided
        if ($userIds = $this->option('user_id')) {
            $query->whereIn('id', $userIds);
        }

        // Apply limit
        $limit = (int) $this->option('limit');
        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get();
    }

    private function processUser(User $user): void
    {
        $categories = ReputationScoreCategory::all();
        $userResult = [
            'user_id' => $user->id,
            'email' => $user->email,
            'categories' => [],
            'total_old' => 0,
            'total_new' => 0,
        ];

        // Categories that are ACTIVE (exclude Senator)
        $activeCategories = $categories->filter(function ($cat) {
            return strtolower($cat->identifier) !== 'senator' && strtolower($cat->name) !== 'senator';
        });
        $activeCount = $activeCategories->count();
        $oldSum = 0;
        $newSum = 0;

        foreach ($categories as $category) {
            $oldScore = $this->calculateOldCategoryScore($user->id, $category->id);
            $newScore = $this->calculateNewCategoryScore($user->id, $category->id);

            $userResult['categories'][$category->id] = [
                'category_name' => $category->name,
                'old_score' => $oldScore,
                'new_score' => $newScore,
                'difference' => $newScore - $oldScore,
                'percentage_change' => $oldScore > 0 ? (($newScore - $oldScore) / $oldScore) * 100 : 0,
            ];

            // Only include active categories for total calculation
            if (strtolower($category->identifier) !== 'senator' && strtolower($category->name) !== 'senator') {
                $oldSum += $oldScore;
                $newSum += $newScore;
            }
        }

        // Final TOTAL score is average of active categories
        if ($activeCount > 0) {
            $userResult['total_old'] = $oldSum / $activeCount;
            $userResult['total_new'] = $newSum / $activeCount;
        } else {
            $userResult['total_old'] = 1.0;
            $userResult['total_new'] = 1.0;
        }

        $userResult['total_difference'] = $userResult['total_new'] - $userResult['total_old'];
        $userResult['total_percentage_change'] = $userResult['total_old'] > 0 ? 
            (($userResult['total_new'] - $userResult['total_old']) / $userResult['total_old']) * 100 : 0;

        $this->comparisonResults[] = $userResult;
    }

    /**
     * Calculate category score using OLD system (averaging latest weighted_score per activity)
     */
    private function calculateOldCategoryScore(int $userId, int $categoryId): float
    {
        // Get all activities for this category
        $activities = QuestActivity::where('reputation_score_category_id', $categoryId)->get();

        if ($activities->isEmpty()) {
            return 1.0; // Default score when no activities exist
        }

        $totalScore = 0;
        $activityCount = 0;

        foreach ($activities as $activity) {
            // Fetch the latest log for this user & activity (old system relied on latest weighted_score)
            $latestLog = QuestActivityLog::where('user_id', $userId)
                ->where('activity_id', $activity->id)
                ->orderBy('created_at', 'desc')
                ->first();

            // Use weighted_score from latest log or default 1 (baseline score)
            $weightedScore = $latestLog ? (float) $latestLog->weighted_score : 1.0;

            $totalScore += $weightedScore;
            $activityCount++;
        }

        return $activityCount > 0 ? $totalScore / $activityCount : 1.0;
    }

    /**
     * Calculate category score using the NEW summation method (independent of service so it works on prod before deploy)
     */
    private function calculateNewCategoryScore(int $userId, int $categoryId): float
    {
        // Get all activities for this category
        $activities = QuestActivity::where('reputation_score_category_id', $categoryId)->get();

        if ($activities->isEmpty()) {
            return 1.0; // Default score
        }

        $totalWeightedPoints = 0;

        foreach ($activities as $activity) {
            // Get the latest log for this activity to get total_points (cumulative sum)
            $latestLog = QuestActivityLog::where('user_id', $userId)
                ->where('activity_id', $activity->id)
                ->orderBy('created_at', 'desc')
                ->first();

            $totalPoints = $latestLog ? $latestLog->total_points : 0;

            // Apply activity weight (default 1 if missing)
            $activityWeight = $activity->weight ?? 1;
            $totalWeightedPoints += $totalPoints * $activityWeight;
        }

        if ($totalWeightedPoints == 0) {
            return 1.0;
        }

        // New formula scaling: divide by 750 then apply formula (aligned with chosen scale)
        $scaledPoints = $totalWeightedPoints / 750;

        $score = 1 + (9 * pow($scaledPoints, 4)) / (
            pow($scaledPoints, 4) +
            100 * pow($scaledPoints, 3) +
            10 * pow($scaledPoints, 2)
        );

        return min(round($score, 8), 10.0);
    }

    /**
     * Test different formula variations to find the best match
     */
    private function testFormulaVariations($totalWeightedPoints): array
    {
        $variations = [];
        
        // Current formula with different scaling
        $scalings = [1000, 500, 300, 200, 150, 100];
        
        foreach ($scalings as $scale) {
            $scaledPoints = $totalWeightedPoints / $scale;
            
            $score = 1 + (9 * pow($scaledPoints, 4)) / (
                pow($scaledPoints, 4) + 
                100 * pow($scaledPoints, 3) + 
                10 * pow($scaledPoints, 2)
            );
            
            $variations["scale_{$scale}"] = min($score, 10.0);
        }
        
        // Alternative formula with different constants
        $scaledPoints = $totalWeightedPoints / 1000;
        
        // More aggressive formula
        $aggressive = 1 + (15 * pow($scaledPoints, 3)) / (
            pow($scaledPoints, 3) + 
            50 * pow($scaledPoints, 2) + 
            5 * $scaledPoints
        );
        $variations["aggressive"] = min($aggressive, 10.0);
        
        // Moderate formula
        $moderate = 1 + (12 * pow($scaledPoints, 4)) / (
            pow($scaledPoints, 4) + 
            60 * pow($scaledPoints, 3) + 
            8 * pow($scaledPoints, 2)
        );
        $variations["moderate"] = min($moderate, 10.0);
        
        return $variations;
    }

    private function displaySummary(): void
    {
        $this->info('📊 COMPARISON SUMMARY');
        $this->line(str_repeat('=', 80));

        $totalUsers = count($this->comparisonResults);
        $categories = ReputationScoreCategory::all();

        // Overall statistics
        $totalOldScore = array_sum(array_column($this->comparisonResults, 'total_old'));
        $totalNewScore = array_sum(array_column($this->comparisonResults, 'total_new'));
        $avgOldScore = $totalUsers > 0 ? $totalOldScore / $totalUsers : 0;
        $avgNewScore = $totalUsers > 0 ? $totalNewScore / $totalUsers : 0;

        $this->line("Total Users Processed: {$totalUsers}");
        $this->line("Average Old Total Score: " . number_format($avgOldScore, 4));
        $this->line("Average New Total Score: " . number_format($avgNewScore, 4));
        $this->line("Overall Change: " . number_format($avgNewScore - $avgOldScore, 4));
        $this->newLine();

        // Category-wise summary
        foreach ($categories as $category) {
            $categoryOldScores = [];
            $categoryNewScores = [];
            
            foreach ($this->comparisonResults as $result) {
                if (isset($result['categories'][$category->id])) {
                    $categoryOldScores[] = $result['categories'][$category->id]['old_score'];
                    $categoryNewScores[] = $result['categories'][$category->id]['new_score'];
                }
            }

            if (!empty($categoryOldScores)) {
                $avgOld = array_sum($categoryOldScores) / count($categoryOldScores);
                $avgNew = array_sum($categoryNewScores) / count($categoryNewScores);
                $change = $avgNew - $avgOld;
                $changePercent = $avgOld > 0 ? ($change / $avgOld) * 100 : 0;

                $this->line("📈 {$category->name} Category:");
                $this->line("   Old Average: " . number_format($avgOld, 4));
                $this->line("   New Average: " . number_format($avgNew, 4));
                $this->line("   Change: " . number_format($change, 4) . " (" . number_format($changePercent, 2) . "%)");
                $this->newLine();
            }
        }
    }

    private function displayDetailedResults(): void
    {
        $threshold = (float) $this->option('threshold');
        $this->info("📋 DETAILED RESULTS (showing differences > {$threshold})");
        $this->line(str_repeat('=', 80));

        $significantChanges = array_filter($this->comparisonResults, function ($result) use ($threshold) {
            return abs($result['total_difference']) > $threshold;
        });

        if (empty($significantChanges)) {
            $this->line("No significant changes found above threshold {$threshold}");
            return;
        }

        // Sort by total difference (descending)
        usort($significantChanges, function ($a, $b) {
            return $b['total_difference'] <=> $a['total_difference'];
        });

        $tableData = [];
        foreach (array_slice($significantChanges, 0, 20) as $result) { // Show top 20
            $tableData[] = [
                'User ID' => $result['user_id'],
                'Email' => substr($result['email'], 0, 20) . '...',
                'Old Total' => number_format($result['total_old'], 2),
                'New Total' => number_format($result['total_new'], 2),
                'Difference' => number_format($result['total_difference'], 2),
                'Change %' => number_format($result['total_percentage_change'], 1) . '%',
            ];
        }

        $this->table([
            'User ID', 'Email', 'Old Total', 'New Total', 'Difference', 'Change %'
        ], $tableData);
    }

    private function exportResults(): void
    {
        $filename = 'scoring_comparison_' . date('Y-m-d_H-i-s') . '.csv';
        $filepath = storage_path('app/' . $filename);

        $file = fopen($filepath, 'w');
        
        // Header
        fputcsv($file, [
            'User ID', 'Email', 'Category', 'Old Score', 'New Score', 
            'Difference', 'Percentage Change'
        ]);

        // Data
        foreach ($this->comparisonResults as $result) {
            foreach ($result['categories'] as $categoryData) {
                fputcsv($file, [
                    $result['user_id'],
                    $result['email'],
                    $categoryData['category_name'],
                    $categoryData['old_score'],
                    $categoryData['new_score'],
                    $categoryData['difference'],
                    $categoryData['percentage_change']
                ]);
            }
        }

        fclose($file);

        $this->info("✅ Results exported to: {$filepath}");
    }
}
