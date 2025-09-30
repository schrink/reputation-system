<?php

namespace App\Console\Commands;

use App\Models\Quest;
use App\Models\QuestActivityLog;
use App\Models\QuestUserCompletion;
use App\Models\User;
use App\Services\LocalReputationScoreService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReactivateQuestCompletion extends Command
{
    protected $signature = 'reputation:quest-reactivate {user_id} {quest_id} {--reason=} {--dry-run} {--confirmed}';
    protected $description = 'Reactivate a revoked quest completion, allowing user to retry';

    public function handle()
    {
        $userId = (int) $this->argument('user_id');
        $questId = (int) $this->argument('quest_id');
        $reason = $this->option('reason') ?? 'Administrative reactivation';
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
            ->where('completed', false)
            ->whereNotNull('revoked_at')
            ->first();

        if (!$completion) {
            $this->error("No revoked quest completion found for user {$userId} and quest {$questId}");
            return 1;
        }

        $this->info("🔍 Found revoked completion: Quest '{$quest->name}' by user {$user->name} ({$user->email})");
        $this->info("📅 Revoked at: {$completion->revoked_at}");
        $this->info("📝 Revoked reason: {$completion->revoked_reason}");
        
        if ($dryRun) {
            $this->info("🔍 DRY RUN MODE - Auto-confirming for testing");
        } else if ($confirmed) {
            $this->info("✅ Confirmed - proceeding with reactivation");
        } else {
            if (!$this->confirm("Are you sure you want to reactivate this quest completion?")) {
                $this->info("Reactivation cancelled.");
                return 0;
            }
        }

        if ($dryRun) {
            $this->info("🔍 DRY RUN MODE - No data will be changed");
        }

        return $this->executeReactivate($user, $quest, $completion, $reason, $dryRun);
    }

    private function executeReactivate(User $user, Quest $quest, QuestUserCompletion $completion, string $reason, bool $dryRun): int
    {
        try {
            DB::beginTransaction();

            if (!$dryRun) {
                // 1. Clear revoked fields from quest completion
                $completion->update([
                    'revoked_at' => null,
                    'revoked_reason' => null,
                    'revoked_by_admin' => false,
                    'completed' => false, // Reset to allow retry
                    'completed_at' => null
                ]);

                // 2. Clear revoked fields from all related activity logs
                QuestActivityLog::where('user_id', $user->id)
                    ->where('quest_id', $quest->id)
                    ->whereNotNull('revoked_at')
                    ->update([
                        'revoked_at' => null,
                        'revoked_reason' => null,
                        'revoked_by_admin' => false
                    ]);

                // 3. Reset all step completions to allow retry
                $stepCompletions = \App\Models\QuestStepCompletion::where('user_id', $user->id)
                    ->whereIn('quest_step_id', $quest->steps->pluck('id'))
                    ->get();

                foreach ($stepCompletions as $stepCompletion) {
                    $stepCompletion->update([
                        'status' => 'not_started',
                        'locked_at' => null,
                        'proofs' => null,
                        'has_appeal' => false
                    ]);
                }

                // 4. Rebuild activity totals for affected activities
                $affectedActivities = QuestActivityLog::where('user_id', $user->id)
                    ->where('quest_id', $quest->id)
                    ->pluck('activity_id')
                    ->unique();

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

                // 7. Log the reactivation action
                Log::info('Quest completion reactivated', [
                    'user_id' => $user->id,
                    'quest_id' => $quest->id,
                    'reason' => $reason,
                    'admin_action' => true
                ]);
            }

            DB::commit();

            if ($dryRun) {
                $this->info("✅ DRY RUN completed - would have reactivated quest completion");
            } else {
                $this->info("✅ Quest completion successfully reactivated");
                $this->info("🔄 User can now retry the quest");
            }

            return 0;

        } catch (\Exception $e) {
            DB::rollback();
            $this->error("❌ Error reactivating quest: {$e->getMessage()}");
            Log::error('Quest reactivation failed', [
                'user_id' => $user->id,
                'quest_id' => $quest->id,
                'error' => $e->getMessage()
            ]);
            return 1;
        }
    }
}