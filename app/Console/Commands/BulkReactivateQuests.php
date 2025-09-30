<?php

namespace App\Console\Commands;

use App\Models\QuestUserCompletion;
use Illuminate\Console\Command;

class BulkReactivateQuests extends Command
{
    protected $signature = 'reputation:quest-bulk-reactivate {--quest-id=} {--user-id=} {--reason=} {--dry-run} {--confirmed}';
    protected $description = 'Bulk reactivate revoked quest completions based on criteria';

    public function handle()
    {
        $questId = $this->option('quest-id');
        $userId = $this->option('user-id');
        $reason = $this->option('reason') ?? 'Bulk administrative reactivation';
        $dryRun = $this->option('dry-run');
        $confirmed = $this->option('confirmed');

        $query = QuestUserCompletion::where('completed', false)
            ->whereNotNull('revoked_at');

        if ($questId) {
            $query->where('quest_id', $questId);
        }

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $completions = $query->get();

        if ($completions->isEmpty()) {
            $this->info("No revoked quest completions found matching criteria");
            return 0;
        }

        $this->info("Found {$completions->count()} revoked completions to reactivate:");

        foreach ($completions as $completion) {
            $this->line("- User {$completion->user_id}, Quest {$completion->quest_id} (Revoked: {$completion->revoked_at})");
        }

        if (!$confirmed && !$dryRun && !$this->confirm("Proceed with bulk reactivation?")) {
            $this->info("Bulk reactivation cancelled");
            return 0;
        }

        foreach ($completions as $completion) {
            $this->call('reputation:quest-reactivate', [
                'user_id' => $completion->user_id,
                'quest_id' => $completion->quest_id,
                '--reason' => $reason,
                $dryRun ? '--dry-run' : ''
            ]);
        }

        $this->info("✅ Bulk reactivation completed");
        return 0;
    }
}