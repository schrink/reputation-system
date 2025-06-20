<?php

namespace App\Console\Commands;

use App\Models\QuestActivityLog;
use App\Models\QuestCategory;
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
            ->with(['questCategory', 'quest'])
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
        
        $categories = QuestCategory::all()->keyBy('id');
        $categoryStats = $questLogs->groupBy('quest_category_id')->map(function ($logs, $categoryId) use ($categories) {
            $category = $categories->get($categoryId);
            $totalPoints = $logs->sum('weighted_score');
            $count = $logs->count();
            $avgPoints = $count > 0 ? $totalPoints / $count : 0;

            return [
                'name' => $category ? $category->name : "Unknown Category (ID: $categoryId)",
                'count' => $count,
                'total_points' => $totalPoints,
                'average_points' => $avgPoints,
                'logs' => $logs
            ];
        });

        $table = [];
        foreach ($categoryStats as $categoryId => $stats) {
            $table[] = [
                'Category' => $stats['name'],
                'Activities' => $stats['count'],
                'Total Points' => number_format($stats['total_points'], 2),
                'Avg Points' => number_format($stats['average_points'], 2),
            ];
        }

        $this->table(['Category', 'Activities', 'Total Points', 'Avg Points'], $table);
    }

    private function displayScoreCalculations(User $user): void
    {
        $this->info("SCORE CALCULATIONS:");
        
        $scores = $this->scoreService->calculateUserScores($user->id);
        $categories = QuestCategory::all()->keyBy('id');

        foreach ($scores as $categoryId => $score) {
            $category = $categories->get($categoryId);
            $categoryName = $category ? $category->name : "Unknown Category (ID: $categoryId)";
            
            $this->line("📊 {$categoryName}:");
            $this->line("   - Final Score: " . number_format($score, 4));
            
            // Show the calculation steps
            $totalPoints = QuestActivityLog::where('user_id', $user->id)
                ->where('quest_category_id', $categoryId)
                ->sum('weighted_score');
            
            $this->line("   - Total Points: " . number_format($totalPoints, 2));
            $this->line("   - Formula: 1 + (9 * P^4) / (P^4 + 10000*P^3 + 100*P^2)");
            $this->line("   - Where P = " . number_format($totalPoints, 2));
            
            if ($totalPoints > 0) {
                $p4 = pow($totalPoints, 4);
                $p3 = pow($totalPoints, 3);
                $p2 = pow($totalPoints, 2);
                $denominator = $p4 + 10000 * $p3 + 100 * $p2;
                $fraction = (9 * $p4) / $denominator;
                
                $this->line("   - Calculation: 1 + (9 * " . number_format($p4, 2) . ") / " . number_format($denominator, 2));
                $this->line("   - Calculation: 1 + " . number_format($fraction, 4) . " = " . number_format(1 + $fraction, 4));
            }
            $this->newLine();
        }

        // Overall summary
        $avgScore = collect($scores)->avg();
        $totalActivities = QuestActivityLog::where('user_id', $user->id)->count();
        $totalPoints = QuestActivityLog::where('user_id', $user->id)->sum('weighted_score');
        
        $this->info("OVERALL SUMMARY:");
        $this->line("- Average Reputation Score: " . number_format($avgScore, 4));
        $this->line("- Total Activities: {$totalActivities}");
        $this->line("- Total Points Earned: " . number_format($totalPoints, 2));
    }

    private function displayDetailedQuestBreakdown(Collection $questLogs): void
    {
        $this->info("DETAILED QUEST BREAKDOWN:");
        
        $table = [];
        foreach ($questLogs as $log) {
            $table[] = [
                'Date' => $log->created_at->format('Y-m-d H:i'),
                'Quest' => $log->quest ? $log->quest->title : 'N/A',
                'Category' => $log->questCategory ? $log->questCategory->name : 'Unknown',
                'Points' => number_format($log->weighted_score, 2),
                'API Sent' => $log->api_sent_at ? 'Yes' : 'No',
                'Status' => $log->status ?? 'N/A'
            ];
        }

        $this->table([
            'Date', 'Quest', 'Category', 'Points', 'API Sent', 'Status'
        ], $table);
    }

    private function compareWithApi(User $user): void
    {
        $this->info("COMPARING WITH API RESULTS:");
        
        try {
            $localScores = $this->scoreService->getUserScores($user->id);
            $apiScores = $user->fetchScoresForSingleUser();
            
            if (empty($apiScores)) {
                $this->warn("Could not fetch API scores for comparison.");
                return;
            }

            $categories = QuestCategory::all()->keyBy('id');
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
                'total_points' => $questLogs->sum('weighted_score'),
                'last_activity' => $questLogs->max('created_at'),
            ],
            'scores' => $this->scoreService->getUserScores($user->id),
            'activities' => $questLogs->map(function ($log) {
                return [
                    'date' => $log->created_at,
                    'quest_id' => $log->quest_id,
                    'quest_title' => $log->quest ? $log->quest->title : null,
                    'category_id' => $log->quest_category_id,
                    'category_name' => $log->questCategory ? $log->questCategory->name : null,
                    'weighted_score' => $log->weighted_score,
                    'status' => $log->status,
                    'api_sent_at' => $log->api_sent_at,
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
            fputcsv($fp, ['Date', 'Quest ID', 'Quest Title', 'Category', 'Points', 'Status', 'API Sent']);
            
            // CSV data
            foreach ($data['activities'] as $activity) {
                fputcsv($fp, [
                    $activity['date'],
                    $activity['quest_id'],
                    $activity['quest_title'],
                    $activity['category_name'],
                    $activity['weighted_score'],
                    $activity['status'],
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