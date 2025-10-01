<?php

namespace App\Console\Commands;

use App\Models\QuestUserCompletion;
use Illuminate\Console\Command;

class BulkRevokeQuests extends Command
{
    protected $signature = 'reputation:quest-bulk-revoke {--quest-id=} {--user-id=} {--reason=} {--dry-run} {--confirmed}';
    protected $description = 'Bulk revoke quest completions based on criteria';

    public function handle()
    {
        $questId = $this->option('quest-id');
        $userId = $this->option('user-id');
        $reason = $this->option('reason') ?? 'Bulk administrative revoke';
        $dryRun = $this->option('dry-run');
        $confirmed = $this->option('confirmed');

        $query = QuestUserCompletion::where('completed', true)
            ->whereNull('revoked_at');

        if ($questId) {
            $query->where('quest_id', $questId);
        }

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $completions = $query->get();

        if ($completions->isEmpty()) {
            $this->info("No quest completions found matching criteria");
            return 0;
        }

        $this->info("Found {$completions->count()} completions to revoke:");

        foreach ($completions as $completion) {
            $this->line("- User {$completion->user_id}, Quest {$completion->quest_id}");
        }

        if (!$confirmed && !$dryRun && !$this->confirm("Proceed with bulk revoke?")) {
            $this->info("Bulk revoke cancelled");
            return 0;
        }

        foreach ($completions as $completion) {
            $this->call('reputation:quest-revoke', [
                'user_id' => $completion->user_id,
                'quest_id' => $completion->quest_id,
                '--reason' => $reason,
                $dryRun ? '--dry-run' : ''
            ]);
        }

        $this->info("✅ Bulk revoke completed");
        return 0;
    }
}