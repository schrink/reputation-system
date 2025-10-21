<?php

namespace App\Console\Commands;

use App\Models\Quest;
use App\Models\QuestActivityLog;
use App\Models\QuestUserCompletion;
use App\Models\PointsByFilterEntry;
use App\Models\User;
use App\Services\LocalReputationScoreService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RevokeQuestCompletion extends Command
{
    protected $signature = 'reputation:quest-revoke {user_id} {quest_id} {--reason=} {--dry-run} {--confirmed}';
    protected $description = 'Revoke a quest completion and remove associated points/logs';

    public function handle()
    {
        $userId = (int) $this->argument('user_id');
        $questId = (int) $this->argument('quest_id');
        $reason = $this->option('reason') ?? 'Administrative decision';
        $dryRun = $this->option('dry-run');
        $confirmed = $this->option('confirmed');

        // Validacija
        $user = User::find($userId);
        $quest = Quest::find($questId);
        
        if (!$user) {
            $this->error("User {$userId} not found");
            return 1;
        }
        
        if (!$quest) {
            $this->error("Quest {$questId} not found");
            return 1;
        }

        $completion = QuestUserCompletion::where('user_id', $userId)
            ->where('quest_id', $questId)
            ->where('completed', true)
            ->first();

        if (!$completion) {
            $this->error("No completed quest found for user {$userId} and quest {$questId}");
            return 1;
        }

        $this->info("🔍 Found completion: Quest '{$quest->name}' by user {$user->name} ({$user->email})");
        
        // Determine interactivity safely: only ask in real CLI with interactive input
        $runningInConsole = app()->runningInConsole();
        $inputInteractive = $this->input && method_exists($this->input, 'isInteractive') ? $this->input->isInteractive() : false;
        $shouldAsk = !$dryRun && !$confirmed && $runningInConsole && $inputInteractive;
        
        if ($dryRun) {
            $this->info("🔍 DRY RUN MODE - Auto-confirming for testing");
        } else if ($confirmed) {
            $this->info("✅ Confirmed - proceeding with revocation");
        } else if ($shouldAsk) {
            if (!$this->confirm("Are you sure you want to revoke this quest completion?")) {
                $this->info("Revoke cancelled.");
                return 0;
            }
        } else {
            $this->info("ℹ️ Non-interactive context detected - auto-confirming revocation");
        }

        if ($dryRun) {
            $this->info("🔍 DRY RUN MODE - No data will be changed");
        }

        return $this->executeRevoke($user, $quest, $completion, $reason, $dryRun);
    }

    private function executeRevoke(User $user, Quest $quest, QuestUserCompletion $completion, string $reason, bool $dryRun): int
    {
        try {
            DB::beginTransaction();

            // 1. Pronađi sve QuestActivityLog zapise vezane za ovu quest completion
            $activityLogs = QuestActivityLog::where('user_id', $user->id)
                ->where('quest_id', $quest->id)
                ->get();

            if ($activityLogs->isEmpty()) {
                $this->warn("No activity logs found for this quest completion");
            } else {
                $this->info("📊 Found {$activityLogs->count()} activity log entries to remove");
                
                foreach ($activityLogs as $log) {
                    $this->line("  - Activity {$log->activity_id}: {$log->points} points");
                }
            }

            if (!$dryRun) {
                // 2. Soft delete QuestActivityLog entries (dodaj reason)
                foreach ($activityLogs as $log) {
                    $log->update([
                        'revoked_at' => now(),
                        'revoked_reason' => $reason,
                        'revoked_by_admin' => true
                    ]);
                    // ili $log->delete(); ako želiš hard delete
                }

                // 3. Update quest completion
                $completion->update([
                    'completed' => false,
                    'revoked_at' => now(),
                    'revoked_reason' => $reason,
                    'revoked_by_admin' => true
                ]);

                // 4. Rebuild activity totals for affected activities
                $affectedActivities = $activityLogs->pluck('activity_id')->unique();
                foreach ($affectedActivities as $activityId) {
                    $this->call('reputation:rebuild-activity-totals', [
                        '--user' => $user->id,
                        '--activity' => $activityId
                    ]);
                }

                // 5. Update points_by_filter_entries
                $this->call('reputation:populate-filter-entries', [
                    '--user' => $user->id
                ]);

                // 6. Refresh user's total reputation score
                app(LocalReputationScoreService::class)->refreshAndPersistUserTotalScore($user->id);

                // 7. Log the revoke action
                Log::warning('Quest completion revoked', [
                    'user_id' => $user->id,
                    'quest_id' => $quest->id,
                    'reason' => $reason,
                    'points_removed' => $activityLogs->sum('points'),
                    'admin_action' => true
                ]);
            }

            DB::commit();

            if ($dryRun) {
                $this->info("✅ DRY RUN completed - would have revoked quest completion");
            } else {
                $this->info("✅ Quest completion successfully revoked");
                $this->info("📉 Removed {$activityLogs->sum('points')} points from user");
            }

            return 0;

        } catch (\Exception $e) {
            DB::rollback();
            $this->error("❌ Error revoking quest: {$e->getMessage()}");
            Log::error('Quest revoke failed', [
                'user_id' => $user->id,
                'quest_id' => $quest->id,
                'error' => $e->getMessage()
            ]);
            return 1;
        }
    }
}