<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use App\Models\ReputationScoreCategory;
use App\Services\LocalReputationScoreService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class TestScoringFormulas extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reputation:scoring-test-formulas
                            {--user_id=* : Specific user IDs to test (optional)}
                            {--limit=20 : Maximum number of users to test}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test different scoring formulas to find the best match for existing data';

    private LocalReputationScoreService $scoreService;

    public function __construct(LocalReputationScoreService $scoreService)
    {
        parent::__construct();
        $this->scoreService = $scoreService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🧪 Testing Different Scoring Formulas');
        $this->newLine();

        $userIds = $this->option('user_id');
        $limit = $this->option('limit');

        if (!empty($userIds)) {
            $users = User::whereIn('id', $userIds)->get();
        } else {
            // Get users who have activity logs
            $userIdsWithLogs = QuestActivityLog::distinct()->pluck('user_id');
            $users = User::whereIn('id', $userIdsWithLogs)
                ->limit($limit)
                ->get();
        }

        $this->info("Testing formulas on {$users->count()} users...");
        $this->newLine();

        $results = [];
        $categories = ReputationScoreCategory::all();

        foreach ($users as $user) {
            $oldScores = $this->calculateOldScores($user->id);
            $newScoreVariations = $this->calculateNewScoreVariations($user->id);

            $results[] = [
                'user_id' => $user->id,
                'email' => $user->email,
                'old_scores' => $oldScores,
                'new_variations' => $newScoreVariations,
            ];
        }

        $this->analyzeResults($results, $categories);
    }

    private function calculateOldScores(int $userId): array
    {
        $oldScores = [];
        $categories = ReputationScoreCategory::all();

        foreach ($categories as $category) {
            $activities = QuestActivity::where('reputation_score_category_id', $category->id)->get();
            
            if ($activities->isEmpty()) {
                $oldScores[$category->id] = 1.0;
                continue;
            }

            $totalScore = 0;
            $activityCount = 0;

            foreach ($activities as $activity) {
                $latestLog = QuestActivityLog::where('user_id', $userId)
                    ->where('activity_id', $activity->id)
                    ->orderBy('created_at', 'desc')
                    ->first();

                $totalScore += $latestLog ? $latestLog->weighted_score : 1;
                $activityCount++;
            }

            $oldScores[$category->id] = $activityCount > 0 ? $totalScore / $activityCount : 1;
        }

        return $oldScores;
    }

    private function calculateNewScoreVariations(int $userId): array
    {
        $variations = [];
        $categories = ReputationScoreCategory::all();

        foreach ($categories as $category) {
            $activities = QuestActivity::where('reputation_score_category_id', $category->id)->get();
            
            if ($activities->isEmpty()) {
                $variations[$category->id] = ['current' => 1.0];
                continue;
            }

            $totalWeightedPoints = 0;

            foreach ($activities as $activity) {
                // Get the latest log for this activity to get total_points (cumulative sum)
                $latestLog = QuestActivityLog::where('user_id', $userId)
                    ->where('activity_id', $activity->id)
                    ->orderBy('created_at', 'desc')
                    ->first();

                $totalPoints = $latestLog ? $latestLog->total_points : 0;

                $activityWeight = $activity->weight ?? 1;
                $weightedPoints = $totalPoints * $activityWeight;
                $totalWeightedPoints += $weightedPoints;
            }

            $variations[$category->id] = $this->testFormulaVariations($totalWeightedPoints);
        }

        return $variations;
    }

    private function testFormulaVariations($totalWeightedPoints): array
    {
        if ($totalWeightedPoints == 0) {
            return ['current' => 1.0];
        }

        $variations = [];
        
        // Test different scaling factors
        $scalings = [100, 150, 200, 250, 300, 400, 500, 750, 1000];
        
        foreach ($scalings as $scale) {
            $scaledPoints = $totalWeightedPoints / $scale;
            
            $score = 1 + (9 * pow($scaledPoints, 4)) / (
                pow($scaledPoints, 4) + 
                100 * pow($scaledPoints, 3) + 
                10 * pow($scaledPoints, 2)
            );
            
            $variations["scale_{$scale}"] = min($score, 10.0);
        }

        // Test alternative formulas
        $scaledPoints = $totalWeightedPoints / 300; // Using 300 as base
        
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

        // Linear component formula
        $linear = 1 + (8 * pow($scaledPoints, 4)) / (
            pow($scaledPoints, 4) + 
            80 * pow($scaledPoints, 3) + 
            12 * pow($scaledPoints, 2)
        ) + (0.1 * $scaledPoints);
        $variations["linear"] = min($linear, 10.0);

        return $variations;
    }

    private function analyzeResults(array $results, Collection $categories): void
    {
        $this->info('📊 FORMULA ANALYSIS RESULTS');
        $this->line('================================================================================');

        $formulaStats = [];
        $formulaNames = [];

        // Initialize stats
        foreach ($results as $result) {
            if (empty($formulaNames)) {
                // Get formula names from first result
                foreach ($result['new_variations'] as $categoryId => $variations) {
                    $formulaNames = array_keys($variations);
                    break;
                }
            }
        }

        foreach ($formulaNames as $formulaName) {
            $formulaStats[$formulaName] = [
                'total_diff' => 0,
                'total_abs_diff' => 0,
                'count' => 0,
                'category_stats' => [],
            ];
        }

        // Calculate differences
        foreach ($results as $result) {
            foreach ($categories as $category) {
                $oldScore = $result['old_scores'][$category->id] ?? 1.0;
                $newVariations = $result['new_variations'][$category->id] ?? [];

                foreach ($formulaNames as $formulaName) {
                    $newScore = $newVariations[$formulaName] ?? 1.0;
                    $diff = $newScore - $oldScore;
                    $absDiff = abs($diff);

                    $formulaStats[$formulaName]['total_diff'] += $diff;
                    $formulaStats[$formulaName]['total_abs_diff'] += $absDiff;
                    $formulaStats[$formulaName]['count']++;

                    if (!isset($formulaStats[$formulaName]['category_stats'][$category->id])) {
                        $formulaStats[$formulaName]['category_stats'][$category->id] = [
                            'total_diff' => 0,
                            'total_abs_diff' => 0,
                            'count' => 0,
                        ];
                    }

                    $formulaStats[$formulaName]['category_stats'][$category->id]['total_diff'] += $diff;
                    $formulaStats[$formulaName]['category_stats'][$category->id]['total_abs_diff'] += $absDiff;
                    $formulaStats[$formulaName]['category_stats'][$category->id]['count']++;
                }
            }
        }

        // Display results
        $bestFormula = null;
        $bestScore = PHP_FLOAT_MAX;

        foreach ($formulaStats as $formulaName => $stats) {
            $avgDiff = $stats['total_diff'] / $stats['count'];
            $avgAbsDiff = $stats['total_abs_diff'] / $stats['count'];

            $this->line("🔧 {$formulaName}:");
            $this->line("   Average Difference: " . number_format($avgDiff, 4));
            $this->line("   Average Absolute Difference: " . number_format($avgAbsDiff, 4));
            
            if ($avgAbsDiff < $bestScore) {
                $bestScore = $avgAbsDiff;
                $bestFormula = $formulaName;
            }

            $this->newLine();
        }

        $this->info("🏆 BEST FORMULA: {$bestFormula}");
        $this->info("   Lowest Average Absolute Difference: " . number_format($bestScore, 4));
        $this->newLine();

        // Display formula details
        $this->displayFormulaDetails($bestFormula);
    }

    private function displayFormulaDetails(string $formulaName): void
    {
        $this->info("📋 RECOMMENDED FORMULA DETAILS:");
        $this->line("================================================================================");

        if (str_starts_with($formulaName, 'scale_')) {
            $scale = str_replace('scale_', '', $formulaName);
            $this->line("Formula Type: Scaling adjustment");
            $this->line("Scaling Factor: ÷{$scale}");
            $this->line("Formula: 1 + (9 × points⁴) / (points⁴ + 100 × points³ + 10 × points²)");
            $this->line("Where: points = totalWeightedPoints / {$scale}");
            
            $this->newLine();
            $this->info("📝 IMPLEMENTATION:");
            $this->line("In LocalReputationScoreService.php, change:");
            $this->line("\$scaledPoints = \$totalWeightedPoints / {$scale}; // Instead of 1000");
            
        } elseif ($formulaName === 'aggressive') {
            $this->line("Formula Type: Aggressive (cubic)");
            $this->line("Formula: 1 + (15 × points³) / (points³ + 50 × points² + 5 × points)");
            $this->line("Where: points = totalWeightedPoints / 300");
            
        } elseif ($formulaName === 'moderate') {
            $this->line("Formula Type: Moderate adjustment");
            $this->line("Formula: 1 + (12 × points⁴) / (points⁴ + 60 × points³ + 8 × points²)");
            $this->line("Where: points = totalWeightedPoints / 300");
            
        } elseif ($formulaName === 'linear') {
            $this->line("Formula Type: Linear component");
            $this->line("Formula: 1 + (8 × points⁴) / (points⁴ + 80 × points³ + 12 × points²) + (0.1 × points)");
            $this->line("Where: points = totalWeightedPoints / 300");
        }
    }
}
