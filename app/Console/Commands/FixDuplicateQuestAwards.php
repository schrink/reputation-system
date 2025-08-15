<?php

namespace App\Console\Commands;

use App\Models\Quest;
use App\Models\QuestActivityLog;
use App\Models\QuestStepCompletion;
use App\Services\LocalReputationScoreService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FixDuplicateQuestAwards extends Command
{
    protected $signature = 'quests:fix-duplicates {--quest= : Quest ID to process} {--user= : User ID to limit} {--dry-run : Do not change data, only report}';
    protected $description = 'Removes duplicate step submissions and duplicate awards/logs for a quest, and recalculates user scores.';

    public function handle()
    {
        $questId = (int)($this->option('quest') ?? 0);
        $userIdFilter = $this->option('user');
        $dryRun = (bool)$this->option('dry-run');

        if (!$questId) {
            $this->error('Please provide --quest=ID');
            return 1;
        }

        $quest = Quest::find($questId);
        if (!$quest) {
            $this->error("Quest {$questId} not found");
            return 1;
        }

        $stepIds = $quest->steps()->pluck('id');
        $this->info("Processing quest {$questId} with " . $stepIds->count() . " step(s)");

        DB::beginTransaction();
        try {
            // 1) Clean duplicate step submissions per (user, step)
            $query = QuestStepCompletion::whereIn('quest_step_id', $stepIds);
            if ($userIdFilter) {
                $query->where('user_id', $userIdFilter);
            }
            $completions = $query->get()->groupBy(fn($c) => $c->user_id . ':' . $c->quest_step_id);

            $deletedCompletions = 0;
            foreach ($completions as $key => $group) {
                $completed = $group->firstWhere('status', 'completed');
                if ($completed) {
                    foreach ($group as $row) {
                        if ($row->id === $completed->id) {
                            continue;
                        }
                        // Delete non-completed duplicates
                        if (in_array($row->status, ['autopending', 'pending', 'locked', 'not_started'])) {
                            if ($dryRun) {
                                $deletedCompletions++;
                            } else {
                                $row->delete();
                                $deletedCompletions++;
                            }
                        }
                    }
                }
            }

            $this->info("Duplicate step submissions to delete: {$deletedCompletions}" . ($dryRun ? ' (dry run)' : ''));

            // 2) Remove duplicate awards/log rows for this quest: keep earliest per (user, activity)
            $logsQuery = QuestActivityLog::where('quest_id', $questId);
            if ($userIdFilter) {
                $logsQuery->where('user_id', $userIdFilter);
            }
            $logs = $logsQuery->orderBy('created_at')->get()->groupBy(fn($l) => $l->user_id . ':' . $l->activity_id);

            $deletedLogs = 0;
            foreach ($logs as $key => $group) {
                // keep first (earliest)
                $keep = $group->first();
                foreach ($group->slice(1) as $extra) {
                    if ($dryRun) {
                        $deletedLogs++;
                    } else {
                        $extra->delete();
                        $deletedLogs++;
                    }
                }
            }

            $this->info("Duplicate quest logs to delete: {$deletedLogs}" . ($dryRun ? ' (dry run)' : ''));

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }

            // 3) Recalculate local reputation scores for affected users
            $affectedUsers = collect();
            if ($userIdFilter) {
                $affectedUsers = collect([(int)$userIdFilter]);
            } else {
                $affectedUsers = QuestActivityLog::where('quest_id', $questId)->distinct()->pluck('user_id');
            }
            $svc = app(LocalReputationScoreService::class);
            foreach ($affectedUsers as $uid) {
                $svc->refreshAndPersistUserTotalScore((int)$uid);
            }

            $this->info('Fix complete.');
            return 0;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('quests:fix-duplicates failed', ['error' => $e->getMessage()]);
            $this->error('Error: ' . $e->getMessage());
            return 1;
        }
    }
}


