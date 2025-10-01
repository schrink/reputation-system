<?php

namespace App\Console\Commands;

use App\Models\Quest;
use App\Services\AI\AIBadgeCompositionService;
use Illuminate\Console\Command;

class TestBadgeComposition extends Command
{
    protected $signature = 'badges:test-composition {quest_id? : Quest ID to test} {--preview : Show preview without applying}';
    protected $description = 'Test AI badge composition with existing SVG elements';

    private AIBadgeCompositionService $badgeComposer;

    public function __construct(AIBadgeCompositionService $badgeComposer)
    {
        parent::__construct();
        $this->badgeComposer = $badgeComposer;
    }

    public function handle()
    {
        $this->info('🎨 Testing AI Badge Composition Service');
        $this->line('Using gpt-image-1 model for intelligent element selection');
        
        $questId = $this->argument('quest_id');
        $previewMode = $this->option('preview');
        
        if ($questId) {
            $this->testSpecificQuest($questId, $previewMode);
        } else {
            $this->testMultipleQuests($previewMode);
        }
    }

    private function testSpecificQuest(int $questId, bool $previewMode): void
    {
        $quest = Quest::with('questType')->find($questId);
        
        if (!$quest) {
            $this->error("Quest with ID {$questId} not found.");
            return;
        }

        $this->info("🔍 Testing quest: \"{$quest->name}\"");
        $this->line("Type: " . ($quest->questType?->name ?? 'General') . " | Points: {$quest->score}");
        
        if ($previewMode) {
            $this->previewBadgeComposition($quest);
        } else {
            $this->applyBadgeComposition($quest);
        }
    }

    private function testMultipleQuests(bool $previewMode): void
    {
        $quests = Quest::with('questType')
            ->whereNull('badge') // Only quests without existing badges
            ->limit(5)
            ->get();
            
        if ($quests->isEmpty()) {
            $this->warn('No quests found without existing badges. Testing with existing quests...');
            $quests = Quest::with('questType')->limit(3)->get();
        }

        $this->info("🔍 Testing {$quests->count()} quests");
        
        foreach ($quests as $quest) {
            $this->line("\n--- Quest: {$quest->name} ---");
            
            if ($previewMode) {
                $this->previewBadgeComposition($quest);
            } else {
                $this->applyBadgeComposition($quest);
            }
        }
    }

    private function previewBadgeComposition(Quest $quest): void
    {
        try {
            $composition = $this->badgeComposer->previewBadgeComposition($quest);
            
            if ($composition) {
                $this->info("✅ Badge composition generated successfully!");
                $this->displayComposition($composition);
            } else {
                $this->warn("⚠️ No badge composition generated.");
            }
            
        } catch (\Exception $e) {
            $this->error("❌ Error during preview: " . $e->getMessage());
        }
    }

    private function applyBadgeComposition(Quest $quest): void
    {
        try {
            $composition = $this->badgeComposer->composeBadgeForQuest($quest);
            
            if ($composition) {
                $applied = $this->badgeComposer->applyBadgeComposition($quest, $composition);
                
                if ($applied) {
                    $this->info("✅ Badge composition applied successfully!");
                    $this->displayComposition($composition);
                    $this->line("   Badge will be rendered via Quest model's generateBadge() method");
                } else {
                    $this->error("❌ Failed to apply badge composition");
                }
            } else {
                $this->warn("⚠️ No badge composition generated.");
            }
            
        } catch (\Exception $e) {
            $this->error("❌ Error during application: " . $e->getMessage());
        }
    }

    private function displayComposition(array $composition): void
    {
        $this->line("📋 Composition Details:");
        $this->line("   Background: " . ($composition['background_name'] ?? 'Unknown') . " (ID: {$composition['background_id']})");
        $this->line("   Figure: " . ($composition['figure_name'] ?? 'Unknown') . " (ID: {$composition['figure_id']})");
        $this->line("   Text: \"{$composition['text']}\"");
        $this->line("   Text Color: {$composition['text_color']}");
        $this->line("   Glow Color: {$composition['text_glow_color']}");
        $this->line("   Reasoning: {$composition['reasoning']}");
        
        if (isset($composition['background_url'])) {
            $this->line("   Background URL: {$composition['background_url']}");
        }
        if (isset($composition['figure_url'])) {
            $this->line("   Figure URL: {$composition['figure_url']}");
        }
    }
} 