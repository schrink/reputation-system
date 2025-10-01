<?php

namespace App\Console\Commands;

use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use App\Models\ReputationScoreCategory;
use App\Models\User;
use App\Services\LocalReputationScoreService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class ReputationUserAnalysisCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reputation:user-analysis 
                            {user : User ID, email, or AFNS username}
                            {--detailed : Show detailed quest breakdown}
                            {--compare : Compare with API results}
                            {--export= : Export to file (csv or json)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Analyze reputation score calculation for a specific user';

    protected LocalReputationScoreService $scoreService;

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
        $userInput = $this->argument('user');
        $user = $this->findUser($userInput);

        if (!$user) {
            $this->error("User not found: {$userInput}");
            return Command::FAILURE;
        }

        $this->info("=== REPUTATION ANALYSIS FOR USER: {$user->name} (ID: {$user->id}) ===");
        $this->newLine();

        // Get user's quest activity logs
        $questLogs = QuestActivityLog::where('user_id', $user->id)
            ->with(['category', 'quest'])
            ->orderBy('created_at')
            ->get();

        if ($questLogs->isEmpty()) {
            $this->warn("No quest activity logs found for this user.");
            return Command::SUCCESS;
        }

        $this->displayUserSummary($user, $questLogs);
        $this->newLine();

        $this->displayCategoryBreakdown($questLogs);
        $this->newLine();

        $this->displayScoreCalculations($user);
        $this->newLine();

        if ($this->option('detailed')) {
            $this->displayDetailedQuestBreakdown($questLogs);
            $this->newLine();
        }

        if ($this->option('compare')) {
            $this->compareWithApi($user);
            $this->newLine();
        }

        $exportFormat = $this->option('export');
        if ($exportFormat) {
            $this->exportAnalysis($user, $questLogs, $exportFormat);
        }

        return Command::SUCCESS;
    }

    private function findUser(string $input): ?User
    {
        // Try to find by ID first
        if (is_numeric($input)) {
            $user = User::find($input);
            if ($user) return $user;
        }

        // Try to find by email
        $user = User::where('email', $input)->first();
        if ($user) return $user;

        // Try to find by AFNS username
        return User::where('afns_username', $input)->first();
    }

    private function displayUserSummary(User $user, Collection $questLogs): void
    {
        $this->info("USER SUMMARY:");
        $this->line("- Name: {$user->name}");
        $this->line("- Email: {$user->email}");
        $this->line("- AFNS Username: " . ($user->afns_username ?? 'Not set'));
        $this->line("- Total Quest Activities: " . $questLogs->count());
        $this->line("- Member Since: " . $user->created_at->format('Y-m-d H:i:s'));
        $this->line("- Last Activity: " . $questLogs->max('created_at')?->format('Y-m-d H:i:s') ?? 'N/A');
    }

    private function displayCategoryBreakdown(Collection $questLogs): void
    {
        $this->info("CATEGORY BREAKDOWN:");
        
        $categories = ReputationScoreCategory::all()->keyBy('id');
        $categoryStats = $questLogs->groupBy('reputation_score_category_id')->map(function ($logs, $categoryId) use ($categories) {
            $category = $categories->get($categoryId);
            
            // Calculate total weighted points for this category using new method
            $totalWeightedPoints = 0;
            $activities = QuestActivity::where('reputation_score_category_id', $categoryId)->get();
            
            foreach ($activities as $activity) {
                // Get the latest log for this activity to get total_points (cumulative sum)
                $latestActivityLog = $logs->where('activity_id', $activity->id)
                    ->sortByDesc('created_at')
                    ->first();
                $totalPoints = $latestActivityLog ? $latestActivityLog->total_points : 0;
                $activityWeight = $activity->weight ?? 1;
                $totalWeightedPoints += $totalPoints * $activityWeight;
            }
            
            $count = $logs->count();
            $avgPoints = $count > 0 ? $totalWeightedPoints / $count : 0;

            return [
                'name' => $category ? $category->name : "Unknown Category (ID: $categoryId)",
                'count' => $count,
                'total_points' => $totalWeightedPoints,
                'average_points' => $avgPoints,
                'logs' => $logs
            ];
        });

        $table = [];
        foreach ($categoryStats as $categoryId => $stats) {
            $table[] = [
                'Category' => $stats['name'],
                'Activities' => $stats['count'],
                'Total Weighted Points' => number_format($stats['total_points'], 2),
                'Avg Weighted Points' => number_format($stats['average_points'], 2),
            ];
        }

        $this->table(['Category', 'Activities', 'Total Weighted Points', 'Avg Weighted Points'], $table);
    }

    private function displayScoreCalculations(User $user): void
    {
        $this->info("SCORE CALCULATIONS:");
        
        $scores = $this->scoreService->calculateUserScores($user->id);
        $categories = ReputationScoreCategory::all()->keyBy('id');

        foreach ($scores as $categoryId => $score) {
            $category = $categories->get($categoryId);
            $categoryName = $category ? $category->name : "Unknown Category (ID: $categoryId)";
            
            $this->line("📊 {$categoryName}:");
            $this->line("   - Final Score: " . number_format($score, 6));
            
            // Show the actual calculation method used by LocalReputationScoreService (NEW METHOD)
            $activities = QuestActivity::where('reputation_score_category_id', $categoryId)->get();
            
            if ($activities->isEmpty()) {
                $this->line("   - No activities found for this category (default score: 1.0)");
            } else {
                $this->line("   - Calculation Method: Sum weighted points then apply formula");
                $this->line("   - Number of Activities: " . $activities->count());
                
                $totalWeightedPoints = 0;
                $activityDetails = [];
                
                foreach ($activities as $activity) {
                    // Get the latest log for this activity to get total_points (cumulative sum)
                    $latestLog = QuestActivityLog::where('user_id', $user->id)
                        ->where('activity_id', $activity->id)
                        ->orderBy('created_at', 'desc')
                        ->first();
                    
                    $totalPoints = $latestLog ? $latestLog->total_points : 0;
                    $activityWeight = $activity->weight ?? 1;
                    $weightedPoints = $totalPoints * $activityWeight;
                    $totalWeightedPoints += $weightedPoints;
                    
                    $activityDetails[] = [
                        'id' => $activity->id,
                        'name' => $activity->name ?? 'Activity ' . $activity->id,
                        'total_points' => $totalPoints,
                        'weight' => $activityWeight,
                        'weighted_points' => $weightedPoints,
                        'has_points' => $totalPoints > 0 ? 'Yes' : 'No (0 points)'
                    ];
                }
                
                $this->line("   - Activity Breakdown:");
                foreach ($activityDetails as $detail) {
                    $this->line("     • {$detail['name']}: {$detail['total_points']} pts × {$detail['weight']} weight = " . 
                               number_format($detail['weighted_points'], 2) . " ({$detail['has_points']})");
                }
                
                $scaledPoints = $totalWeightedPoints / 750; // Align with LocalReputationScoreService
                $this->line("   - Total Weighted Points: " . number_format($totalWeightedPoints, 2));
                $this->line("   - Scaled Points (÷750): " . number_format($scaledPoints, 4));
                $this->line("   - Formula Applied: 1 + (9 × scaled⁴) / (scaled⁴ + 100×scaled³ + 10×scaled²)");
                $this->line("   - Final Score: " . number_format($score, 6));
            }
            $this->newLine();
        }

        // Overall summary using new calculation (ACTIVE CATEGORIES ONLY: 1,2,3)
        $activeCategoryIds = [1, 2, 3];
        $activeScores = array_values(array_intersect_key($scores, array_flip($activeCategoryIds)));
        $avgScore = count($activeScores) > 0 ? array_sum($activeScores) / count($activeScores) : 0;
        $totalActivities = QuestActivityLog::where('user_id', $user->id)->count();
        
        // Calculate total raw points correctly (max total_points per activity, then sum across activities)
        $totalRawPoints = QuestActivityLog::where('user_id', $user->id)
            ->selectRaw('activity_id, MAX(total_points) as max_total_points')
            ->groupBy('activity_id')
            ->get()
            ->sum('max_total_points');
        
        $this->info("OVERALL SUMMARY:");
        $this->line("- Average Reputation Score: " . number_format($avgScore, 4));
        $this->line("- Total Activities: {$totalActivities}");
        $this->line("- Total Raw Points Earned: " . number_format($totalRawPoints, 2));
    }

    private function displayDetailedQuestBreakdown(Collection $questLogs): void
    {
        $this->info("DETAILED QUEST BREAKDOWN:");
        $this->line("Note: Individual weighted_score values shown below are historical records.");
        $this->line("Final category scores use the new weighted points summation method.");
        $this->newLine();
        
        $table = [];
        foreach ($questLogs as $log) {
            $table[] = [
                'Date' => $log->created_at->format('Y-m-d H:i'),
                'Quest' => $log->quest ? $log->quest->title : 'N/A',
                'Category' => $log->category ? $log->category->name : 'Unknown',
                'Points' => $log->points ?? 0,
                'Total Points' => $log->total_points ?? 0,
                'Weighted Score' => number_format($log->weighted_score, 2),
                'API Sent' => $log->sent_to_api_at ? 'Yes' : 'No',
            ];
        }

        $this->table([
            'Date', 'Quest', 'Category', 'Points', 'Total Points', 'Weighted Score', 'API Sent'
        ], $table);
    }

    private function compareWithApi(User $user): void
    {
        $this->info("COMPARING WITH API RESULTS:");
        
        try {
            $localScores = $this->scoreService->getUserScores($user->id);
            
            if (!$user->wallet_address || $user->wallet_address === 'Not connected') {
                $this->warn("User does not have a wallet address. API comparison not possible.");
                return;
            }
            
            $apiScores = User::fetchScoresForSingleUser($user->wallet_address);
            
            if (empty($apiScores)) {
                $this->warn("Could not fetch API scores for comparison.");
                return;
            }

            $categories = ReputationScoreCategory::all()->keyBy('id');
            $table = [];

            foreach ($localScores as $categoryId => $localScore) {
                $category = $categories->get($categoryId);
                $categoryName = $category ? $category->name : "Unknown (ID: $categoryId)";
                $apiScore = $apiScores[$categoryId] ?? 0;
                $difference = $localScore - $apiScore;
                $percentDiff = $apiScore > 0 ? (($difference / $apiScore) * 100) : 0;

                $table[] = [
                    'Category' => $categoryName,
                    'Local Score' => number_format($localScore, 4),
                    'API Score' => number_format($apiScore, 4),
                    'Difference' => number_format($difference, 4),
                    'Percent Diff' => number_format($percentDiff, 2) . '%'
                ];
            }

            $this->table([
                'Category', 'Local Score', 'API Score', 'Difference', 'Percent Diff'
            ], $table);

        } catch (\Exception $e) {
            $this->error("Error comparing with API: " . $e->getMessage());
        }
    }

    private function exportAnalysis(User $user, Collection $questLogs, string $format): void
    {
        // Calculate total weighted points using new method
        $totalWeightedPoints = 0;
        $categories = ReputationScoreCategory::all();
        foreach ($categories as $category) {
            $activities = QuestActivity::where('reputation_score_category_id', $category->id)->get();
            foreach ($activities as $activity) {
                // Get the latest log for this activity to get total_points (cumulative sum)
                $latestLog = QuestActivityLog::where('user_id', $user->id)
                    ->where('activity_id', $activity->id)
                    ->orderBy('created_at', 'desc')
                    ->first();
                $totalPoints = $latestLog ? $latestLog->total_points : 0;
                $activityWeight = $activity->weight ?? 1;
                $totalWeightedPoints += $totalPoints * $activityWeight;
            }
        }
        
        $data = [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'afns_username' => $user->afns_username,
                'created_at' => $user->created_at,
            ],
            'summary' => [
                'total_activities' => $questLogs->count(),
                'total_raw_points' => $questLogs->groupBy('activity_id')->map(function ($logs) {
                    return $logs->max('total_points');
                })->sum(),
                'total_weighted_points' => $totalWeightedPoints,
                'calculation_method' => 'new_weighted_points_summation',
                'last_activity' => $questLogs->max('created_at'),
            ],
            'scores' => $this->scoreService->getUserScores($user->id),
            'activities' => $questLogs->map(function ($log) {
                return [
                    'date' => $log->created_at,
                    'quest_id' => $log->quest_id,
                    'quest_title' => $log->quest ? $log->quest->title : null,
                    'category_id' => $log->reputation_score_category_id,
                    'category_name' => $log->category ? $log->category->name : null,
                    'points' => $log->points,
                    'total_points' => $log->total_points,
                    'weighted_score' => $log->weighted_score, // Historical record
                    'api_sent_at' => $log->sent_to_api_at,
                ];
            })->toArray()
        ];

        $filename = "user_reputation_analysis_{$user->id}_" . now()->format('Y-m-d_H-i-s');
        
        if ($format === 'json') {
            $filepath = storage_path("app/{$filename}.json");
            file_put_contents($filepath, json_encode($data, JSON_PRETTY_PRINT));
        } elseif ($format === 'csv') {
            $filepath = storage_path("app/{$filename}.csv");
            $fp = fopen($filepath, 'w');
            
            // CSV headers
            fputcsv($fp, ['Date', 'Quest ID', 'Quest Title', 'Category', 'Points', 'Total Points', 'Weighted Score (Historical)', 'API Sent']);
            
            // CSV data
            foreach ($data['activities'] as $activity) {
                fputcsv($fp, [
                    $activity['date'],
                    $activity['quest_id'],
                    $activity['quest_title'],
                    $activity['category_name'],
                    $activity['points'],
                    $activity['total_points'],
                    $activity['weighted_score'],
                    $activity['api_sent_at'] ? 'Yes' : 'No'
                ]);
            }
            fclose($fp);
        } else {
            $this->error("Unsupported export format: {$format}. Use 'json' or 'csv'.");
            return;
        }

        $this->info("Analysis exported to: {$filepath}");
    }
} 