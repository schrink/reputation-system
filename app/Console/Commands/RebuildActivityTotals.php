<?php

namespace App\Console\Commands;

use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use App\Models\User;
use App\Services\LocalReputationScoreService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RebuildActivityTotals extends Command
{
    protected $signature = 'reputation:rebuild-activity-totals {--user=} {--activity=} {--dry-run}';
    protected $description = 'Recompute total_points, score, and weighted_score in QuestActivityLog cumulatively (by user, activity)';

    public function handle()
    {
        $userId = $this->option('user');
        $activityId = $this->option('activity');
        $dryRun = (bool)$this->option('dry-run');

        $users = $userId ? User::where('id', $userId)->get() : User::whereNotNull('id')->select('id')->get();

        foreach ($users as $user) {
            $userIdInt = (int)$user->id;
            $this->info("Processing user {$userIdInt}");

            $activityIds = $activityId
                ? collect([(int)$activityId])
                : QuestActivityLog::where('user_id', $userIdInt)
                    ->whereNull('revoked_at') // Only process non-revoked logs
                    ->distinct()->pluck('activity_id');

            foreach ($activityIds as $actId) {
                $actId = (int)$actId;
                $activity = QuestActivity::find($actId);
                if (!$activity) {
                    $this->warn("Activity {$actId} not found. Skipping.");
                    continue;
                }

                $weight = (float)($activity->weight ?? 1);
                $cumulative = 0;
                $updated = 0;

                $logs = QuestActivityLog::where('user_id', $userIdInt)
                    ->where('activity_id', $actId)
                    ->whereNull('revoked_at') // Only process non-revoked logs
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->get();

                foreach ($logs as $log) {
                    $cumulative += (int)$log->points;
                    // Recompute score from cumulative
                    $denominator = pow($cumulative, 4) + (10000 * pow($cumulative, 3)) + (100 * pow($cumulative, 2));
                    $calculatedScore = ($cumulative <= 0 || $denominator == 0)
                        ? 0
                        : 1 + (9 * pow($cumulative, 4)) / $denominator;
                    $calculatedScore = round($calculatedScore, 8);
                    $weightedScore = round($calculatedScore * $weight, 8);

                    if ($dryRun) {
                        $updated++;
                        continue;
                    }

                    $log->total_points = $cumulative;
                    $log->score = $calculatedScore;
                    $log->weighted_score = $weightedScore;
                    $log->save();
                    $updated++;
                }

                $this->info("User {$userIdInt}, activity {$actId}: recomputed {$updated} rows.");
            }

            if (!$dryRun) {
                try {
                    app(LocalReputationScoreService::class)->refreshAndPersistUserTotalScore($userIdInt);
                } catch (\Throwable $e) {
                    Log::error('Failed to refresh total score after rebuild', ['user_id' => $userIdInt, 'error' => $e->getMessage()]);
                }
            }
        }

        $this->info('Rebuild completed.');
        return 0;
    }
}


