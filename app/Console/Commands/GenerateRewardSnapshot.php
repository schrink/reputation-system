<?php

namespace App\Console\Commands;

use App\Models\PointsByFilterEntry;
use App\Models\QuestActivity;
use App\Models\SocialAccount;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GenerateRewardSnapshot extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rewards:generate-snapshot {--dry-run : Show what would be generated without writing files}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate reward snapshot for cAP3X distribution: snapshot table, CSV for dripdropz, and control TXT file';

    /**
     * Reward tiers configuration
     */
    private array $rewardTiers = [
        'october' => [
            1 => 5000,
            2 => 3500,
            3 => 2000,
            4 => 1000,  // 4th-10th
            11 => 500,  // 11th-50th
            51 => 250,  // 51st-100th
        ],
        'alltime' => [
            1 => 5000,
            2 => 3500,
            3 => 2000,
            4 => 1000,  // 4th-10th
            11 => 500,  // 11th-50th
            51 => 250,  // 51st-100th
        ],
        'telegram' => [
            1 => 10000,
            2 => 7000,
            3 => 4000,
            4 => 2000,  // 4th-10th
            11 => 1000, // 11th-50th
            51 => 500,  // 51st-100th
        ],
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        
        $this->info('🚀 Starting Reward Snapshot Generation...');
        if ($dryRun) {
            $this->warn('⚠️  DRY RUN MODE - Files and snapshot will be created for verification and overwritten on real run');
        }
        
        $snapshotTime = Carbon::now('UTC');
        $cutoffTime = (clone $snapshotTime)->startOfDay();
        $this->info("📅 Snapshot Time: {$snapshotTime->toDateTimeString()} UTC");
        $this->info("⏱️  Cutoff Time: {$cutoffTime->toDateTimeString()} UTC (exclude newer)");
        
        // Get Telegram Points activity ID
        $telegramActivity = QuestActivity::where('name', 'Telegram Points')
            ->where('reputation_score_category_id', 1)
            ->first();
        
        if (!$telegramActivity) {
            $this->error('❌ Telegram Points activity not found!');
            return self::FAILURE;
        }
        
        $telegramActivityId = $telegramActivity->id;
        $this->info("✅ Telegram Points Activity ID: {$telegramActivityId}");
        
        // Get all eligible users with payout wallet (Cardano or Prime)
        $this->info('🔍 Fetching users with payout wallets (Cardano/Prime)...');
        
        $usersWithWallets = User::whereNull('banned_at')
            ->whereHas('socialAccounts', function ($query) {
                $query->where(function($w){
                    $w->whereIn('provider', ['cardano', 'prime'])
                      ->where('provider_id', 'not like', 'addr_test%');
                });
            })
            ->with(['socialAccounts' => function ($query) {
                $query->where(function($w){
                    $w->whereIn('provider', ['cardano', 'prime'])
                      ->where('provider_id', 'not like', 'addr_test%');
                });
            }])
            ->get();
        
        $this->info("📊 Found {$usersWithWallets->count()} users with payout wallet (cardano/prime)");
        
        // Fetch rankings for each category
        $this->info('📈 Calculating rankings...');
        
        // October Top Points (2025-10) - Citizen category (category_id = 1)
        $octoberRankings = $this->getRankings('2025-10', 1, null);
        
        // All-Time Highest Scores - all categories, all activities (respect cutoff)
        $alltimeRankings = $this->getAlltimeRankingsByLogs($cutoffTime);
        
        // Telegram Mini App - sorted by tg_points from proofs, not by filter entries points
        $telegramRankings = $this->getTelegramRankings($telegramActivityId);
        
        
        // Prepare snapshot data
        $allSnapshots = []; // snapshots for ALL eligible users (wallet or not)
        $snapshots = [];    // snapshots only for users with Cardano wallet (used for totals/CSV)
        $csvData = [];
        $controlData = [
            '4000_threshold' => [],
            'october' => [],
            'alltime' => [],
            'telegram' => [],
        ];

        // Stats for terminal output (total = all users, wallet = only users with Cardano wallet)
        $stats = [
            'threshold' => ['total' => 0, 'wallet' => 0, 'walletReward' => 0],
            'october'   => ['total' => count($octoberRankings), 'wallet' => 0, 'walletReward' => 0],
            'alltime'   => ['total' => count($alltimeRankings), 'wallet' => 0, 'walletReward' => 0],
            'telegram'  => ['total' => count($telegramRankings), 'wallet' => 0, 'walletReward' => 0],
        ];
        
        $this->info('💰 Calculating rewards for each user...');

        // 1) Determine all eligible user IDs (ALL users, no wallet filter)
        // Citizen 4000 threshold before cutoff using raw logs
        $citizen4000Ids = DB::table('quest_activity_logs')
            ->select('user_id', DB::raw('SUM(points) as sum_points'))
            ->whereNull('revoked_at')
            ->where('reputation_score_category_id', 1)
            ->where('created_at', '<', $cutoffTime)
            ->groupBy('user_id')
            ->havingRaw('SUM(points) >= 4000')
            ->pluck('user_id')
            ->toArray();

        $stats['threshold']['total'] = count($citizen4000Ids);

        $allUserIds = array_unique(array_merge(
            array_keys($octoberRankings),
            array_keys($alltimeRankings),
            array_keys($telegramRankings),
            $citizen4000Ids
        ));

        // 2) Load user models for these IDs (with optional Cardano wallets)
        $users = User::whereIn('id', $allUserIds)
            ->select('id', 'afns', 'profile', 'total_score')
            ->with(['socialAccounts' => function ($q) {
                $q->where(function($w){
                        $w->where('provider', 'prime')
                          ->orWhere(function($w2){
                              $w2->where('provider', 'cardano')
                                 ->where('provider_id', 'not like', 'addr_test%');
                          });
                    })
                  ->orderByDesc('created_at')
                  ->orderByDesc('id');
            }])
            ->get()
            ->keyBy('id');

        foreach ($allUserIds as $userId) {
            $user = $users->get($userId);
            if (!$user) { continue; }

            // Choose the most recently added payout wallet among cardano/prime; skip testnet cardano (addr_test)
            $payoutAccount = $user->socialAccounts->first(function($acc){
                if (str_starts_with($acc->provider_id, 'addr_test')) {
                    return false;
                }
                return in_array($acc->provider, ['cardano', 'prime']);
            });
            $walletAddress = $payoutAccount?->provider_id;
            // If PRIME and hex/raw (not starting with addr1/addr_test1), try normalize to bech32
            if ($payoutAccount && $payoutAccount->provider === 'prime' && $walletAddress && !preg_match('/^(addr1|addr_test1)/', $walletAddress)) {
                $converter = new \App\RepScore\Verification\Handlers\WalletVerificationHandler();
                $converted = $converter->hexToBech32Address($walletAddress, false);
                if ($converted) {
                    $walletAddress = $converted;
                }
            }
            $hasWallet = !empty($walletAddress) && !str_starts_with($walletAddress, 'addr_test');

            $totalScore = (float) ($user->total_score ?? 0);

            // Get points for each category
            $octoberPoints = $this->getUserPoints($userId, '2025-10', 1, null);
            $alltimePoints = $this->getUserAlltimePointsByLogs($userId, $cutoffTime);
            $citizenPoints = $this->getUserCitizenAlltimePointsByLogs($userId, $cutoffTime);
            $telegramPoints = $this->getUserTelegramPoints($userId, $telegramActivityId);

            // Get rankings
            $octoberRank = $octoberRankings[$userId] ?? null;
            $alltimeRank = $alltimeRankings[$userId] ?? null;
            $telegramRank = $telegramRankings[$userId] ?? null;

            // Calculate rewards
            $reward4000 = in_array($userId, $citizen4000Ids, true) ? 65 : 0;
            $rewardOctober = $this->calculateRewardForRank($octoberRank, 'october');
            $rewardAlltime = $this->calculateRewardForRank($alltimeRank, 'alltime');
            $rewardTelegram = $this->calculateRewardForRank($telegramRank, 'telegram');

            $totalReward = $reward4000 + $rewardOctober + $rewardAlltime + $rewardTelegram;

            if ($totalReward === 0) {
                // Still record snapshot with zero if desired? Skip to reduce noise.
                continue;
            }

            $snapshot = [
                'user_id' => $userId,
                'total_score' => $totalScore,
                'october_points' => $octoberPoints,
                'alltime_points' => $alltimePoints,
                'telegram_miniapp_points' => $telegramPoints,
                'reward_4000_threshold' => $reward4000,
                'reward_october_rank' => $rewardOctober,
                'reward_alltime_rank' => $rewardAlltime,
                'reward_telegram_rank' => $rewardTelegram,
                'total_reward_capex' => $totalReward,
                'cardano_wallet' => $hasWallet ? $walletAddress : null,
                'october_rank' => $octoberRank,
                'alltime_rank' => $alltimeRank,
                'telegram_rank' => $telegramRank,
                'snapshot_at' => $snapshotTime,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $allSnapshots[] = $snapshot; // include everyone

            if ($hasWallet) {
                $snapshots[] = $snapshot; // wallet-only for totals/CSV

                // CSV row
                if (!str_starts_with($walletAddress, 'addr_test')) {
                    $csvData[] = [
                        'wallet' => $walletAddress,
                        'capex' => $totalReward,
                    ];
                }

                // Control data (wallet-only display)
                if ($reward4000 > 0) {
                    $controlData['4000_threshold'][] = [
                        'wallet' => $walletAddress,
                        'afns' => $user->afns ?? 'N/A',
                        'score' => $citizenPoints,
                        'reward' => $reward4000,
                    ];
                    $stats['threshold']['wallet']++;
                    $stats['threshold']['walletReward'] += $reward4000;
                }

                if ($rewardOctober > 0 && $octoberRank !== null) {
                    $controlData['october'][] = [
                        'rank' => $octoberRank,
                        'wallet' => $walletAddress,
                        'afns' => $user->afns ?? 'N/A',
                        'points' => $octoberPoints,
                        'reward' => $rewardOctober,
                    ];
                    $stats['october']['wallet']++;
                    $stats['october']['walletReward'] += $rewardOctober;
                }

                if ($rewardAlltime > 0 && $alltimeRank !== null) {
                    $controlData['alltime'][] = [
                        'rank' => $alltimeRank,
                        'wallet' => $walletAddress,
                        'afns' => $user->afns ?? 'N/A',
                        'points' => (int) $totalScore, // display total_score for all-time section
                        'reward' => $rewardAlltime,
                    ];
                    $stats['alltime']['wallet']++;
                    $stats['alltime']['walletReward'] += $rewardAlltime;
                }

                if ($rewardTelegram > 0 && $telegramRank !== null) {
                    $controlData['telegram'][] = [
                        'rank' => $telegramRank,
                        'wallet' => $walletAddress,
                        'afns' => $user->afns ?? 'N/A',
                        'points' => $telegramPoints,
                        'reward' => $rewardTelegram,
                    ];
                    $stats['telegram']['wallet']++;
                    $stats['telegram']['walletReward'] += $rewardTelegram;
                }
            }
        }
        
        // Sort control data by rank/score
        usort($controlData['october'], fn($a, $b) => $a['rank'] <=> $b['rank']);
        usort($controlData['alltime'], fn($a, $b) => $a['rank'] <=> $b['rank']);
        usort($controlData['telegram'], fn($a, $b) => $a['rank'] <=> $b['rank']);
        usort($controlData['4000_threshold'], fn($a, $b) => $b['score'] <=> $a['score']);
        
        // Aggregate CSV by wallet (sum duplicates)
        $walletTotals = [];
        foreach ($csvData as $row) {
            $wallet = trim((string)($row['wallet'] ?? ''));
            $amount = (int)($row['capex'] ?? 0);
            if ($wallet === '' || $amount <= 0) {
                continue;
            }
            $walletTotals[$wallet] = ($walletTotals[$wallet] ?? 0) + $amount;
        }

        // Display summary in terminal (use aggregated totals for accuracy)
        $aggregatedTotalCapex = array_sum($walletTotals);
        $this->displaySummary($snapshots, $controlData, $stats, $aggregatedTotalCapex);
        
        // Save to database
        $this->info('💾 Saving snapshots to database (overwrite existing)...');
        DB::table('reward_snapshots')->delete();
        DB::table('reward_snapshots')->insert($allSnapshots);
        $this->info("✅ Saved " . count($allSnapshots) . " snapshots to database");
        
        // Generate CSV file
        $this->info('📄 Generating CSV file for dripdropz...');
        $timestampStr = $snapshotTime->format('Ymd_His');
        $csvPath = storage_path('app/rewards/dripdropz_' . $timestampStr . '.csv');
        $this->ensureDirectoryExists(dirname($csvPath));
        
        $csvHandle = fopen($csvPath, 'w');
        fputcsv($csvHandle, ['wallet', 'amount']); // Header
        foreach ($walletTotals as $wallet => $amount) {
            fputcsv($csvHandle, [$wallet, $amount]);
        }
        
        fclose($csvHandle);
        $this->info("✅ CSV saved to: {$csvPath}");
        
        // Generate control TXT file
        $this->info('📋 Generating control TXT file...');
        $txtPath = storage_path('app/rewards/control_' . $timestampStr . '.txt');
        
        $txtContent = $this->generateControlTxt($controlData, $snapshotTime);
        file_put_contents($txtPath, $txtContent);
        $this->info("✅ Control TXT saved to: {$txtPath}");
        
        $this->info('🎉 Snapshot generation complete!');
        
        return self::SUCCESS;
    }
    
    /**
     * Get rankings for a specific filter combination
     * Calculates rankings for ALL users (not filtered by Cardano wallet)
     */
    private function getRankings(?string $datePeriod, ?int $categoryId, ?int $activityId): array
    {
        // If ALL params are null (All-Time unfiltered), use users.total_score like LeaderboardController
        if ($datePeriod === null && $categoryId === null && $activityId === null) {
            $results = DB::table('users')
                ->whereNull('banned_at')
                ->select('id', DB::raw('total_score as points'))
                ->orderByDesc('total_score')
                ->limit(1000)
                ->get();

            $rankings = [];
            foreach ($results as $index => $row) {
                $rankings[$row->id] = $index + 1;
            }
            return $rankings;
        }

        $query = DB::table('points_by_filter_entries as p')
            ->join('users', 'users.id', '=', 'p.user_id')
            ->whereNull('users.banned_at')
            ->where('p.points', '>', 0);
        
        if ($datePeriod !== null) {
            $query->where('p.date_period', $datePeriod);
        } else {
            $query->whereNull('p.date_period');
        }
        
        if ($categoryId !== null) {
            $query->where('p.category_id', $categoryId);
        } else {
            $query->whereNull('p.category_id');
        }
        
        if ($activityId !== null) {
            $query->where('p.activity_id', $activityId);
        } else {
            $query->whereNull('p.activity_id');
        }
        
            $results = $query
                ->select('users.id', 'p.points')
                ->orderByDesc('p.points')
                ->limit(1000) // Match LeaderboardController
                ->get();
        
        $rankings = [];
        foreach ($results as $index => $result) {
            // UI uses non-compressed ranks
            $rankings[$result->id] = $index + 1;
        }
        
        return $rankings;
    }
    
    /**
     * Get user points for a specific filter combination
     */
    private function getUserPoints(int $userId, ?string $datePeriod, ?int $categoryId, ?int $activityId): int
    {
        $query = DB::table('points_by_filter_entries')
            ->where('user_id', $userId)
            ->where('points', '>', 0);
        
        if ($datePeriod !== null) {
            $query->where('date_period', $datePeriod);
        } else {
            $query->whereNull('date_period');
        }
        
        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        } else {
            $query->whereNull('category_id');
        }
        
        if ($activityId !== null) {
            $query->where('activity_id', $activityId);
        } else {
            $query->whereNull('activity_id');
        }
        
        $entry = $query->first();
        
        return $entry ? (int) $entry->points : 0;
    }

    /** All-time rankings before cutoff using quest_activity_logs */
    private function getAlltimeRankingsByLogs(Carbon $cutoff): array
    {
        $results = DB::table('quest_activity_logs')
            ->select('user_id', DB::raw('SUM(points) as sum_points'))
            ->whereNull('revoked_at')
            ->where('created_at', '<', $cutoff)
            ->groupBy('user_id')
            ->orderByDesc(DB::raw('SUM(points)'))
            ->limit(1000)
            ->get();

        $rankings = [];
        foreach ($results as $index => $row) {
            $rankings[$row->user_id] = $index + 1;
        }
        return $rankings;
    }

    private function getUserAlltimePointsByLogs(int $userId, Carbon $cutoff): int
    {
        $row = DB::table('quest_activity_logs')
            ->select(DB::raw('SUM(points) as sum_points'))
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->where('created_at', '<', $cutoff)
            ->first();
        return $row && $row->sum_points ? (int) $row->sum_points : 0;
    }

    private function getUserCitizenAlltimePointsByLogs(int $userId, Carbon $cutoff): int
    {
        $row = DB::table('quest_activity_logs')
            ->select(DB::raw('SUM(points) as sum_points'))
            ->where('user_id', $userId)
            ->where('reputation_score_category_id', 1)
            ->whereNull('revoked_at')
            ->where('created_at', '<', $cutoff)
            ->first();
        return $row && $row->sum_points ? (int) $row->sum_points : 0;
    }
    
    /**
     * Get Telegram Mini App rankings - sorted by tg_points from proofs, not by filter entries
     * Same logic as LeaderboardController
     */
    private function getTelegramRankings(int $telegramActivityId): array
    {
        // Build subquery for tg_points from quest_step_completions
        $cutoff = Carbon::now('UTC')->startOfDay();
        $tgSub = DB::table('quest_step_completions as qsc')
            ->join('quest_steps as qs', 'qs.id', '=', 'qsc.quest_step_id')
            ->where('qs.script_path', 'TelegramApiVerifier')
            ->where('qsc.status', 'completed')
            ->where('qsc.created_at', '<', $cutoff)
            ->selectRaw(
                'qsc.user_id as user_id, MAX(CAST(JSON_UNQUOTE(JSON_EXTRACT(qsc.proofs, \'$.tg_points\')) AS UNSIGNED)) as tg_points'
            )
            ->groupBy('qsc.user_id');
        
        $query = DB::table('points_by_filter_entries as p')
            ->where('p.activity_id', $telegramActivityId)
            ->where('p.points', '>', 0)
            ->whereNull('p.category_id')
            ->whereNull('p.date_period')
            ->join('users', 'users.id', '=', 'p.user_id')
            ->whereNull('users.banned_at')
            ->leftJoinSub($tgSub, 'tg', function ($join) {
                $join->on('tg.user_id', '=', 'users.id');
            })
            ->select([
                'users.id',
                DB::raw('COALESCE(tg.tg_points, 0) as tg_points'),
                'p.points as rep_points',
            ])
            ->orderByDesc(DB::raw('COALESCE(tg.tg_points, 0)'))
            ->orderByDesc('p.points') // tiebreaker by converted rep points
            ->limit(1000) // Match LeaderboardController
            ->get();
        
        $rankings = [];
        foreach ($query as $index => $result) {
            // UI uses non-compressed ranks (index + 1)
            $rankings[$result->id] = $index + 1;
        }
        
        return $rankings;
    }
    
    /**
     * Get user's Telegram Mini App points from proofs (tg_points)
     */
    private function getUserTelegramPoints(int $userId, int $telegramActivityId): int
    {
        $cutoff = Carbon::now('UTC')->startOfDay();
        $completion = DB::table('quest_step_completions as qsc')
            ->join('quest_steps as qs', 'qs.id', '=', 'qsc.quest_step_id')
            ->where('qs.script_path', 'TelegramApiVerifier')
            ->where('qsc.user_id', $userId)
            ->where('qsc.status', 'completed')
            ->where('qsc.created_at', '<', $cutoff)
            ->selectRaw(
                'MAX(CAST(JSON_UNQUOTE(JSON_EXTRACT(qsc.proofs, \'$.tg_points\')) AS UNSIGNED)) as tg_points'
            )
            ->first();
        
        return $completion && $completion->tg_points ? (int) $completion->tg_points : 0;
    }
    
    /**
     * Calculate reward for a given rank
     */
    private function calculateRewardForRank(?int $rank, string $category): int
    {
        if ($rank === null || $rank > 100) {
            return 0;
        }
        
        $tiers = $this->rewardTiers[$category];
        
        if ($rank === 1) {
            return $tiers[1];
        } elseif ($rank === 2) {
            return $tiers[2];
        } elseif ($rank === 3) {
            return $tiers[3];
        } elseif ($rank >= 4 && $rank <= 10) {
            return $tiers[4];
        } elseif ($rank >= 11 && $rank <= 50) {
            return $tiers[11];
        } elseif ($rank >= 51 && $rank <= 100) {
            return $tiers[51];
        }
        
        return 0;
    }
    
    /**
     * Display summary in terminal
     */
    private function displaySummary(array $snapshots, array $controlData, array $stats, int $aggregatedTotalCapex): void
    {
        $this->newLine();
        $this->info('═══════════════════════════════════════════════════════');
        $this->info('📊 REWARD SUMMARY');
        $this->info('═══════════════════════════════════════════════════════');
        
        $totalUsers = count($snapshots);
        $totalCapex = $aggregatedTotalCapex; // use aggregated (per wallet) total
        
        $this->info("Total Eligible Users (with wallet): {$totalUsers}");
        $this->info("Total cAP3X to Distribute (wallet): {$totalCapex}");
        $this->newLine();
        
        // 4000 Threshold
        $thresholdCount = count($controlData['4000_threshold']);
        $thresholdTotal = array_sum(array_column($controlData['4000_threshold'], 'reward'));
        $this->info("🔹 4,000 Citizen Points Threshold:");
        $this->line("   - Eligible Users (all): {$stats['threshold']['total']}");
        $this->line("   - Eligible Users (wallet): {$thresholdCount}");
        $this->line("   - Total Reward (wallet): {$thresholdTotal} cAP3X");
        
        // October Rankings
        $octoberCount = count($controlData['october']);
        $octoberTotal = array_sum(array_column($controlData['october'], 'reward'));
        $this->info("🔹 October Top Points:");
        $this->line("   - Eligible Users (all): {$stats['october']['total']}");
        $this->line("   - Eligible Users (wallet): {$octoberCount}");
        $this->line("   - Total Reward (wallet): {$octoberTotal} cAP3X");
        if ($octoberCount > 0) {
            $top3 = array_slice($controlData['october'], 0, 3);
            foreach ($top3 as $user) {
                $this->line("   - Rank #{$user['rank']}: {$user['afns']} ({$user['points']} pts) - {$user['reward']} cAP3X");
            }
        }
        
        // All-Time Rankings
        $alltimeCount = count($controlData['alltime']);
        $alltimeTotal = array_sum(array_column($controlData['alltime'], 'reward'));
        $this->info("🔹 All-Time Highest Scores:");
        $this->line("   - Eligible Users (all): {$stats['alltime']['total']}");
        $this->line("   - Eligible Users (wallet): {$alltimeCount}");
        $this->line("   - Total Reward (wallet): {$alltimeTotal} cAP3X");
        if ($alltimeCount > 0) {
            $top3 = array_slice($controlData['alltime'], 0, 3);
            foreach ($top3 as $user) {
                $this->line("   - Rank #{$user['rank']}: {$user['afns']} ({$user['points']} pts) - {$user['reward']} cAP3X");
            }
        }
        
        // Telegram Rankings
        $telegramCount = count($controlData['telegram']);
        $telegramTotal = array_sum(array_column($controlData['telegram'], 'reward'));
        $this->info("🔹 Telegram Mini App:");
        $this->line("   - Eligible Users (all): {$stats['telegram']['total']}");
        $this->line("   - Eligible Users (wallet): {$telegramCount}");
        $this->line("   - Total Reward (wallet): {$telegramTotal} cAP3X");
        if ($telegramCount > 0) {
            $top3 = array_slice($controlData['telegram'], 0, 3);
            foreach ($top3 as $user) {
                $this->line("   - Rank #{$user['rank']}: {$user['afns']} ({$user['points']} pts) - {$user['reward']} cAP3X");
            }
        }
        
        $this->newLine();
        $this->info('═══════════════════════════════════════════════════════');
        $this->info('');
        $this->info('💰 TOTAL cAP3X TO DISTRIBUTE: ' . number_format($totalCapex, 0, ',', '.') . ' cAP3X');
        $this->info('═══════════════════════════════════════════════════════');
    }
    
    /**
     * Generate control TXT file content
     */
    private function generateControlTxt(array $controlData, Carbon $snapshotTime): string
    {
        $content = "REWARD SNAPSHOT CONTROL FILE\n";
        $content .= "Generated: {$snapshotTime->toDateTimeString()} UTC\n";
        $content .= str_repeat('=', 80) . "\n\n";
        
        // 4000 Threshold
        $content .= "1. 4,000 CITIZEN POINTS THRESHOLD\n";
        $content .= str_repeat('-', 80) . "\n";
        $content .= "All users who reached 4000+ points receive 65 cAP3X\n\n";
        
        if (empty($controlData['4000_threshold'])) {
            $content .= "No users eligible for this reward.\n\n";
        } else {
            foreach ($controlData['4000_threshold'] as $index => $user) {
                $content .= sprintf(
                    "%d. %s (Score: %.2f pts) - %d cAP3X\n",
                    $index + 1,
                    $user['afns'],
                    $user['score'],
                    $user['reward']
                );
            }
            $content .= "\n";
        }
        
        // October Rankings
        $content .= "2. OCTOBER TOP POINTS\n";
        $content .= str_repeat('-', 80) . "\n";
        $content .= "Rankings based on points earned in October 2025\n";
        $content .= "Rewards: 1st=5000, 2nd=3500, 3rd=2000, 4th-10th=1000, 11th-50th=500, 51st-100th=250 cAP3X\n\n";
        
        if (empty($controlData['october'])) {
            $content .= "No users eligible for this reward.\n\n";
        } else {
            foreach ($controlData['october'] as $user) {
                $content .= sprintf(
                    "Rank #%d: %s (%d pts) - %d cAP3X\n",
                    $user['rank'],
                    $user['afns'],
                    $user['points'],
                    $user['reward']
                );
            }
            $content .= "\n";
        }
        
        // All-Time Rankings
        $content .= "3. ALL-TIME HIGHEST SCORES\n";
        $content .= str_repeat('-', 80) . "\n";
        $content .= "Rankings based on all-time total points\n";
        $content .= "Rewards: 1st=5000, 2nd=3500, 3rd=2000, 4th-10th=1000, 11th-50th=500, 51st-100th=250 cAP3X\n\n";
        
        if (empty($controlData['alltime'])) {
            $content .= "No users eligible for this reward.\n\n";
        } else {
            foreach ($controlData['alltime'] as $user) {
                $content .= sprintf(
                    "Rank #%d: %s (%d pts) - %d cAP3X\n",
                    $user['rank'],
                    $user['afns'],
                    $user['points'],
                    $user['reward']
                );
            }
            $content .= "\n";
        }
        
        // Telegram Rankings
        $content .= "4. TELEGRAM MINI APP\n";
        $content .= str_repeat('-', 80) . "\n";
        $content .= "Rankings based on Telegram Mini App points (all-time)\n";
        $content .= "Rewards: 1st=10000, 2nd=7000, 3rd=4000, 4th-10th=2000, 11th-50th=1000, 51st-100th=500 cAP3X\n\n";
        
        if (empty($controlData['telegram'])) {
            $content .= "No users eligible for this reward.\n\n";
        } else {
            foreach ($controlData['telegram'] as $user) {
                $content .= sprintf(
                    "Rank #%d: %s (%d pts) - %d cAP3X\n",
                    $user['rank'],
                    $user['afns'],
                    $user['points'],
                    $user['reward']
                );
            }
            $content .= "\n";
        }
        
        $content .= str_repeat('=', 80) . "\n";
        $content .= "END OF CONTROL FILE\n";
        
        return $content;
    }
    
    /**
     * Ensure directory exists
     */
    private function ensureDirectoryExists(string $directory): void
    {
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
    }
}
