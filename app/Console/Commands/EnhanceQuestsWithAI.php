<?php

namespace App\Console\Commands;

use App\Models\Quest;
use App\Models\QuestStep;
use App\Services\AI\AIContentEnhancer;
use App\Services\AI\AIImageGenerationService;
use App\Services\AI\AIBadgeCompositionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class EnhanceQuestsWithAI extends Command
{
    protected $signature = 'reputation:quests-enhance 
                            {--quest=* : Specific quest IDs to enhance}
                            {--batch-size=5 : Number of quests to process in one batch}
                            {--text : Generate AI enhanced text content}
                            {--badge : Generate AI smart badge compositions}
                            {--cover : Generate AI cover images}
                            {--all : Enable all enhancement modes (text, badge, cover)}
                            {--force : Force re-enhancement of already enhanced quests}
                            {--dry-run : Show what would be enhanced without making changes}';

    protected $description = 'Enhance existing quests with AI-generated content with selective modes';

    private AIContentEnhancer $contentEnhancer;
    private AIImageGenerationService $imageGenerator;
    private AIBadgeCompositionService $badgeComposer;

        public function __construct(
        AIContentEnhancer $contentEnhancer,
        AIImageGenerationService $imageGenerator,
        AIBadgeCompositionService $badgeComposer
    ) {
        parent::__construct();
        $this->contentEnhancer = $contentEnhancer;
        $this->imageGenerator = $imageGenerator;
        $this->badgeComposer = $badgeComposer;
    }

    public function handle()
    {
        $this->info('🚀 Starting Quest AI Enhancement Process...');

        if (!config('services.openai.api_key')) {
            $this->error('❌ OpenAI API key not configured. Please set OPENAI_API_KEY in your environment.');
            return 1;
        }

        // Determine enhancement modes
        $modes = $this->getEnhancementModes();
        
        if (empty($modes)) {
            $this->error('❌ Please specify at least one enhancement mode: --text, --badge, --cover, or --all');
            return 1;
        }

        $this->info('📋 Enhancement modes: ' . implode(', ', $modes));

        // Get quests to enhance
        $quests = $this->getQuestsToEnhance();
        
        if ($quests->isEmpty()) {
            $this->info('✅ No quests found for enhancement.');
            return 0;
        }

        $this->info("📋 Found {$quests->count()} quests to enhance");

        if ($this->option('dry-run')) {
            $this->showDryRun($quests);
            return 0;
        }

        // Process quests in batches
        $batchSize = $this->option('batch-size');
        $batches = $quests->chunk($batchSize);
        $totalBatches = $batches->count();
        
        $enhanced = 0;
        $failed = 0;

        foreach ($batches as $batchIndex => $batch) {
            $this->info("📦 Processing batch " . ($batchIndex + 1) . " of $totalBatches");
            
            foreach ($batch as $quest) {
                $result = $this->enhanceQuest($quest, $modes);
                
                if ($result['success']) {
                    $enhanced++;
                    $this->info("✅ Enhanced: {$quest->name} (ID: {$quest->id})");
                } else {
                    $failed++;
                    $this->error("❌ Failed to enhance quest {$quest->id}: {$result['error']}");
                }
                
                $this->showProgress($enhanced + $failed, $quests->count());
            }
        }

        $this->info("\n📊 Enhancement Summary:");
        $this->info("✅ Successfully enhanced: {$enhanced}");
        $this->info("❌ Failed enhancements: {$failed}");
        $this->info("📋 Total processed: " . ($enhanced + $failed));

        $this->info("\n🎉 Quest enhancement completed!");
        $this->info("📖 Enhanced content is stored and can be viewed through:");
        $this->info("   • Nova admin panel");
        $this->info("   • Quest preview endpoints");
        $this->info("   • Cache storage keys: quest_enhancements_{quest_id}");

        return 0;
    }

    /**
     * Get enhancement modes from options
     */
    private function getEnhancementModes(): array
    {
        $modes = [];
        
        if ($this->option('all')) {
            return ['text', 'badge', 'cover'];
        }
        
        if ($this->option('text')) {
            $modes[] = 'text';
        }
        
        if ($this->option('badge')) {
            $modes[] = 'badge';
        }
        
        if ($this->option('cover')) {
            $modes[] = 'cover';
        }
        
        return $modes;
    }

    /**
     * Enhance quest with selected modes
     */
    private function enhanceQuest(Quest $quest, array $modes): array
    {
        try {
            DB::beginTransaction();

            $results = [];

            // Text enhancement
            if (in_array('text', $modes)) {
                $enhancements = $this->contentEnhancer->enhanceQuestContent($quest, [
                    'ecosystem_context' => 'Apex Fusion reputation ecosystem',
                    'target_audience' => 'blockchain enthusiasts and developers',
                    'narrative_theme' => 'achievement and growth'
                ]);
                
                $this->storeEnhancements($quest, $enhancements);
                $results['text'] = $enhancements;
            }

            // Badge enhancement
            if (in_array('badge', $modes)) {
                $badgeResult = $this->generateBadge($quest);
                $results['badge'] = $badgeResult;
            }

            // Cover image enhancement
            if (in_array('cover', $modes)) {
                $coverResult = $this->generateCoverImage($quest);
                $results['cover'] = $coverResult;
            }

            DB::commit();

            // Mark quest as enhanced
            $this->markQuestAsEnhanced($quest->id);

            return [
                'success' => true,
                'results' => $results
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
     * Clean AI-generated text from prefixes and unnecessary quotes
     */
    private function cleanAIGeneratedText(string $text): string
    {
        // Remove common AI prefixes
        $text = preg_replace('/^Enhanced Step Name:\s*/', '', $text);
        $text = preg_replace('/^Enhanced Description:\s*/', '', $text);
        $text = preg_replace('/^Enhanced Title:\s*/', '', $text);
        $text = preg_replace('/^Enhanced:\s*/', '', $text);
        
        // Remove unnecessary quotes from titles (but keep quotes that are part of content)
        $text = trim($text);
        if (preg_match('/^"([^"]*)"$/', $text, $matches)) {
            // If the entire text is wrapped in quotes, remove them
            $text = $matches[1];
        }
        
        // Clean up whitespace
        $text = trim($text);
        $text = preg_replace('/\n\s*\n/', "\n\n", $text); // Remove excessive newlines
        $text = preg_replace('/^\s+/', '', $text); // Remove leading whitespace
        
        return $text;
    }

    /**
     * Store enhanced content and backup original content
     */
    private function storeEnhancements(Quest $quest, array $enhancements): void
    {
        // First backup the original content
        $this->backupOriginalContent($quest);
        
        // Apply AI enhancements to the actual quest
        $quest->update([
            'name' => $enhancements['enhanced_title'] ?? $quest->name,
            'description' => $enhancements['narrative_description'] ?? $quest->description,
        ]);

        // Update quest steps
        if (isset($enhancements['step_narratives'])) {
            foreach ($quest->steps as $step) {
                if (isset($enhancements['step_narratives'][$step->id])) {
                    $stepEnhancement = $enhancements['step_narratives'][$step->id];
                    $step->update([
                        'name' => $stepEnhancement['enhanced_name'] ?? $step->name,
                        'description' => $stepEnhancement['enhanced_description'] ?? $step->description,
                    ]);
                }
            }
        }

        // Store full enhancement data in cache
        Cache::put("quest_enhancements_{$quest->id}", $enhancements, now()->addMonths(3));
    }

    /**
     * Backup original quest content before enhancement
     */
    private function backupOriginalContent(Quest $quest): void
    {
        $originalContent = [
            'quest_id' => $quest->id,
            'original_name' => $quest->name,
            'original_description' => $quest->description,
            'original_steps' => $quest->steps->map(function ($step) {
                return [
                    'id' => $step->id,
                    'name' => $step->name,
                    'description' => $step->description,
                ];
            })->toArray(),
            'backed_up_at' => now(),
        ];

        Cache::put("quest_original_content_{$quest->id}", $originalContent, now()->addYear());
    }

    /**
     * Generate badge composition
     */
    private function generateBadge(Quest $quest): array
    {
        $badgeComposition = $this->badgeComposer->composeBadgeForQuest($quest);
        if ($badgeComposition) {
            $applied = $this->badgeComposer->applyBadgeComposition($quest, $badgeComposition);
            if ($applied) {
                return $badgeComposition;
            }
        }
        
        return [];
    }

    /**
     * Generate cover image
     */
    private function generateCoverImage(Quest $quest): array
    {
        $coverPath = $this->imageGenerator->generateQuestCover($quest);
        
        if ($coverPath) {
            // Add cover image to quest's media collection
            $quest->addMedia($coverPath)->toMediaCollection('cover');
            return ['path' => $coverPath];
        }
        
        return [];
    }

    /**
     * Mark quest as enhanced
     */
    private function markQuestAsEnhanced(int $questId): void
    {
        $enhancedIds = collect(Cache::get('enhanced_quest_ids', []))->push($questId)->unique()->toArray();
        Cache::put('enhanced_quest_ids', $enhancedIds, now()->addYear());
    }

    /**
     * Get quests that need enhancement
     */
    private function getQuestsToEnhance()
    {
        $query = Quest::with(['questType', 'steps']);
        
        // If specific quest IDs provided
        if ($questIds = $this->option('quest')) {
            $query->whereIn('id', $questIds);
        } else {
            // Filter out already enhanced quests unless force is used
            if (!$this->option('force')) {
                $enhancedQuestIds = collect(Cache::get('enhanced_quest_ids', []))->toArray();
                if (!empty($enhancedQuestIds)) {
                    $query->whereNotIn('id', $enhancedQuestIds);
                }
            }
        }
        
        return $query->get();
    }

    /**
     * Show progress bar
     */
    private function showProgress(int $current, int $total): void
    {
        $percentage = round(($current / $total) * 100);
        $barLength = 50;
        $filledLength = round(($percentage / 100) * $barLength);
        $bar = str_repeat('█', $filledLength) . str_repeat('░', $barLength - $filledLength);
        
        $this->line("🔄 Progress: [{$bar}] {$current}/{$total} ({$percentage}%)");
    }

    /**
     * Show dry run results
     */
    private function showDryRun($quests): void
    {
        $this->info("\n🔍 Dry Run Results:");
        $this->info("The following quests would be enhanced:");

        foreach ($quests as $quest) {
            // Calculate total points from quest activities (quest_activity_quest.weight)
            $totalPoints = $quest->questActivities()->sum('quest_activity_quest.weight');
            
            $this->line("📋 Quest {$quest->id}: {$quest->name}");
            $this->line("   Description: " . Str::limit($quest->description, 100));
            $this->line("   Steps: {$quest->steps->count()}");
            $this->line("   Total Points: {$totalPoints}");
            $this->line("");
        }
    }
} 