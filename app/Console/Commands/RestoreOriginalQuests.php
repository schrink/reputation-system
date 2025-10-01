<?php

namespace App\Console\Commands;

use App\Models\Quest;
use App\Models\QuestStep;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RestoreOriginalQuests extends Command
{
    protected $signature = 'reputation:quests-restore-original 
                            {--quest=* : Specific quest IDs to restore}
                            {--all : Restore all quests that have backups}
                            {--dry-run : Show what would be restored without making changes}';

    protected $description = 'Restore original quest content from backup before AI enhancement';

    public function handle()
    {
        $this->info('🔄 Starting Original Quest Restoration...');

        $questIds = $this->option('quest');
        $restoreAll = $this->option('all');
        $dryRun = $this->option('dry-run');

        if (empty($questIds) && !$restoreAll) {
            $this->error('❌ Please specify quest IDs (--quest=1,2,3) or use --all flag');
            return 1;
        }

        // Get quests to restore
        $quests = $this->getQuestsToRestore($questIds, $restoreAll);
        
        if ($quests->isEmpty()) {
            $this->info('✅ No quests found for restoration.');
            return 0;
        }

        $this->info("📋 Found {$quests->count()} quests to restore");

        if ($dryRun) {
            $this->showDryRun($quests);
            return 0;
        }

        // Restore quests
        $restored = 0;
        $failed = 0;

        foreach ($quests as $quest) {
            $result = $this->restoreQuest($quest);
            
            if ($result['success']) {
                $restored++;
                $this->info("✅ Restored: {$quest->name} (ID: {$quest->id})");
            } else {
                $failed++;
                $this->error("❌ Failed to restore quest {$quest->id}: {$result['error']}");
            }
        }

        $this->info("\n📊 Restoration Summary:");
        $this->info("✅ Successfully restored: {$restored}");
        $this->info("❌ Failed restorations: {$failed}");
        $this->info("📋 Total processed: " . ($restored + $failed));

        return 0;
    }

    /**
     * Get quests to restore based on options
     */
    private function getQuestsToRestore(array $questIds, bool $restoreAll)
    {
        $query = Quest::with(['steps']);

        if ($restoreAll) {
            // Find all quests that have backups
            $availableBackups = $this->getAvailableBackups();
            $query->whereIn('id', $availableBackups);
        } else {
            $query->whereIn('id', $questIds);
        }

        return $query->get()->filter(function ($quest) {
            return Cache::has("quest_original_content_{$quest->id}");
        });
    }

    /**
     * Get all available backup IDs
     */
    private function getAvailableBackups(): array
    {
        $backups = [];
        
        // This is a simplified approach - in production you might want to 
        // store a list of backup IDs in a separate cache key
        for ($i = 1; $i <= 1000; $i++) {
            if (Cache::has("quest_original_content_{$i}")) {
                $backups[] = $i;
            }
        }
        
        return $backups;
    }

    /**
     * Restore a single quest
     */
    private function restoreQuest(Quest $quest): array
    {
        try {
            DB::beginTransaction();

            $backup = Cache::get("quest_original_content_{$quest->id}");
            
            if (!$backup) {
                return [
                    'success' => false,
                    'error' => 'No backup found'
                ];
            }

            // Restore quest data
            $quest->update([
                'name' => $backup['original_name'],
                'description' => $backup['original_description'],
            ]);

            // Restore quest steps
            if (isset($backup['original_steps'])) {
                foreach ($backup['original_steps'] as $stepData) {
                    $step = QuestStep::find($stepData['id']);
                    if ($step) {
                        $step->update([
                            'name' => $stepData['name'],
                            'description' => $stepData['description'],
                        ]);
                    }
                }
            }

            DB::commit();

            // Clear enhancement cache
            Cache::forget("quest_enhancements_{$quest->id}");
            Cache::forget("enhanced_quest_ids");

            return [
                'success' => true,
                'backup_date' => $backup['backed_up_at'] ?? 'Unknown'
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Show dry run results
     */
    private function showDryRun($quests): void
    {
        $this->info("\n🔍 Dry Run Results:");
        $this->info("The following quests would be restored:");

        foreach ($quests as $quest) {
            $backup = Cache::get("quest_original_content_{$quest->id}");
            
            $this->line("📋 Quest {$quest->id}: {$quest->name}");
            $this->line("   Current: {$quest->name}");
            $this->line("   Would restore to: {$backup['original_name']}");
            $this->line("   Backup date: " . ($backup['backed_up_at'] ?? 'Unknown'));
            $this->line("   Steps to restore: " . count($backup['original_steps'] ?? []));
            $this->line("");
        }
    }
} 