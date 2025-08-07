<?php

namespace App\Services\AI;

use App\Models\Quest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class AIContentEnhancer
{
    private string $openaiApiKey;
    private string $baseUrl = 'https://api.openai.com/v1';

    public function __construct()
    {
        $this->openaiApiKey = config('services.openai.api_key');
    }

    /**
     * Enhance quest content with AI-generated improvements
     */
    public function enhanceQuestContent(Quest $quest, array $options = []): array
    {
        $context = $this->buildQuestContext($quest, $options);
        
        $enhancements = [
            'enhanced_title' => $this->generateEnhancedTitle($quest, $context),
            'narrative_description' => $this->generateEnhancedDescription($quest, $context),
            'engaging_introduction' => $this->generateEngagingIntroduction($quest, $context),
            'completion_celebration' => $this->generateCompletionCelebration($quest, $context),
            'step_narratives' => $this->enhanceStepNarratives($quest, $context),
            'badge_story' => $this->generateBadgeStory($quest, $context),
            'difficulty_assessment' => $this->assessDifficulty($quest, $context),
            'engagement_score' => $this->calculateEngagementScore($quest, $context)
        ];

        // Store enhancement metadata
        $this->storeEnhancementMetadata($quest, $enhancements, $context);

        return $enhancements;
    }

    /**
     * Generate enhanced, narrative-driven description
     */
    public function generateEnhancedDescription(Quest $quest, array $context = []): string
    {
        $prompt = $this->buildDescriptionPrompt($quest, $context);
        
        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => $this->getDescriptionSystemPrompt()],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 500,
            'temperature' => 0.7
        ]);

        return $this->cleanAIResponse($response['choices'][0]['message']['content'] ?? '');
    }

    /**
     * Generate enhanced, narrative-driven title
     */
    public function generateEnhancedTitle(Quest $quest, array $context = []): string
    {
        $prompt = $this->buildTitlePrompt($quest, $context);
        
        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => $this->getTitleSystemPrompt()],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 50,
            'temperature' => 0.8
        ]);

        return $this->cleanAIResponse($response['choices'][0]['message']['content'] ?? '');
    }

    /**
     * Generate engaging quest introduction
     */
    private function generateEngagingIntroduction(Quest $quest, array $context): string
    {
        $prompt = $this->buildIntroductionPrompt($quest, $context);
        
        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => $this->getIntroductionSystemPrompt()],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 300,
            'temperature' => 0.8
        ]);

        return $this->cleanAIResponse($response['choices'][0]['message']['content'] ?? '');
    }

    /**
     * Generate completion celebration narrative
     */
    private function generateCompletionCelebration(Quest $quest, array $context): string
    {
        $prompt = $this->buildCompletionPrompt($quest, $context);
        
        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => $this->getCompletionSystemPrompt()],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 250,
            'temperature' => 0.7
        ]);

        return trim($response['choices'][0]['message']['content'] ?? '');
    }

    /**
     * Enhance step narratives with clean formatting
     */
    private function enhanceStepNarratives(Quest $quest, array $context): array
    {
        $stepNarratives = [];
        
        foreach ($quest->steps as $step) {
            $stepNarratives[$step->id] = [
                'enhanced_name' => $this->enhanceStepName($step, $context),
                'enhanced_description' => $this->enhanceStepDescription($step, $context)
            ];
        }
        
        return $stepNarratives;
    }

    /**
     * Enhance step name without prefixes
     */
    private function enhanceStepName($step, array $context): string
    {
        $prompt = "Enhance this quest step name to be more engaging:

Current step: {$step->name}
Quest context: " . ($context['quest_name'] ?? 'Unknown Quest') . "

Requirements:
- Make it more engaging and action-oriented
- Keep it concise (2-6 words max)
- Remove any technical prefixes or numbering
- Make it feel like part of an adventure
- Don't add quotes or labels like 'Step:' or 'Enhanced:'

Examples of good outputs:
'Connect Your Digital Wallet'
'Forge Your First Block'
'Claim Your Staking Rewards'

Generate the enhanced step name now:";

        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => $this->getStepTitleSystemPrompt()],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 30,
            'temperature' => 0.7
        ]);

        return $this->cleanAIResponse($response['choices'][0]['message']['content'] ?? '');
    }

    /**
     * Enhance step description without prefixes
     */
    private function enhanceStepDescription($step, array $context): string
    {
        $prompt = "Transform this quest step description into an engaging narrative without any prefixes.

Original Step: {$step->name}
Original Description: {$step->description}
Context: " . ($context['quest_name'] ?? 'Unknown Quest') . "

Requirements:
- Write a compelling description that guides the user
- Remove any prefixes like 'Description:', 'Step:', etc.
- Make it clear and actionable while being engaging
- Keep the core instructions intact
- Return ONLY the clean description, no formatting

Generate the enhanced step description now:";

        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => $this->getStepDescriptionSystemPrompt()],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 200,
            'temperature' => 0.7
        ]);

        return $this->cleanAIResponse($response['choices'][0]['message']['content'] ?? '');
    }

    /**
     * Generate enhanced step description
     */
    public function generateEnhancedStepDescription($step, Quest $quest, array $context = []): string
    {
        $prompt = $this->buildStepDescriptionPrompt($step, $quest, $context);
        
        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => $this->getStepDescriptionSystemPrompt()],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 200,
            'temperature' => 0.7
        ]);

        return $this->cleanAIResponse($response['choices'][0]['message']['content'] ?? '');
    }

    /**
     * Generate enhanced step title
     */
    public function generateEnhancedStepTitle($step, Quest $quest, array $context = []): string
    {
        $prompt = $this->buildStepTitlePrompt($step, $quest, $context);
        
        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => $this->getStepTitleSystemPrompt()],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 50,
            'temperature' => 0.8
        ]);

        return $this->cleanAIResponse($response['choices'][0]['message']['content'] ?? '');
    }

    /**
     * Build quest context for AI enhancement
     */
    private function buildQuestContext(Quest $quest, array $options): array
    {
        // Calculate total points from quest activities (quest_activity_quest.weight)
        $totalPoints = $quest->questActivities()->sum('quest_activity_quest.weight');
        
        return [
            'quest_id' => $quest->id,
            'original_name' => $quest->name,
            'original_description' => $quest->description,
            'quest_type' => $quest->questType?->name ?? 'General',
            'points' => $totalPoints,
            'quest_activities' => $quest->questActivities->pluck('name')->toArray(),
            'activities_count' => $quest->questActivities->count(),
            'badge_type' => $quest->badge_type,
            'is_team_quest' => $quest->is_team_quest,
            'steps_count' => $quest->steps->count(),
            'ecosystem_context' => $options['ecosystem_context'] ?? 'Apex Fusion reputation system',
            'target_audience' => $options['target_audience'] ?? 'blockchain enthusiasts',
            'narrative_theme' => $options['narrative_theme'] ?? 'achievement and growth',
            'difficulty_level' => $options['difficulty_level'] ?? 'intermediate'
        ];
    }

    /**
     * Get system prompt for description enhancement
     */
    private function getDescriptionSystemPrompt(): string
    {
        return "You are a skilled narrative writer specializing in blockchain and gaming content. Your task is to enhance quest descriptions with compelling, immersive narratives that capture the essence of Web3 adventures. Return only the enhanced description without any prefixes, formatting, or explanations.";
    }

    /**
     * Get system prompt for title enhancement
     */
    private function getTitleSystemPrompt(): string
    {
        return "You are a creative title writer specializing in blockchain and gaming content. Your task is to generate compelling, memorable quest titles that capture the essence of Web3 adventures. Return only the enhanced title without any prefixes, formatting, or explanations.";
    }

    /**
     * Get system prompt for introduction enhancement
     */
    private function getIntroductionSystemPrompt(): string
    {
        return "You are crafting the opening moment of a quest experience. Create an immersive introduction that hooks the user's attention, establishes the quest's importance, and builds excitement for the journey ahead. Use vivid imagery and personal connection to the Apex Fusion world.";
    }

    /**
     * Get system prompt for completion celebration enhancement
     */
    private function getCompletionSystemPrompt(): string
    {
        return "You are celebrating a user's achievement. Create a satisfying completion message that recognizes their effort, celebrates their growth, and connects their achievement to their broader journey in the Apex Fusion ecosystem. Make them feel proud and motivated for what's next.";
    }

    /**
     * Get system prompt for step enhancement
     */
    private function getStepSystemPrompt(): string
    {
        return "You are enhancing individual quest steps. Make each step feel like a meaningful part of the larger quest narrative while providing clear, actionable guidance. Include motivation and context for why this step matters in their journey. Return ONLY the requested content without prefixes like 'Enhanced step name:' or quotes around titles.";
    }

    /**
     * Get system prompt for step description enhancement
     */
    private function getStepDescriptionSystemPrompt(): string
    {
        return "You are a technical writer specializing in blockchain and gaming content. Your task is to enhance step descriptions with clear, engaging instructions that guide users through Web3 processes. Return only the enhanced description without any prefixes, formatting, or explanations.";
    }

    /**
     * Get system prompt for step title enhancement
     */
    private function getStepTitleSystemPrompt(): string
    {
        return "You are a creative writer specializing in blockchain and gaming content. Your task is to generate compelling, clear step titles that capture the essence of specific Web3 actions. Return only the enhanced title without any prefixes, formatting, or explanations.";
    }

    /**
     * Build specific prompts for content enhancement
     */
    private function buildTitleEnhancementPrompt(Quest $quest, array $context): string
    {
        return "Current quest title: \"{$quest->name}\"
        
Quest context:
- Description: {$quest->description}
- Type: {$context['quest_type']}
- Points: {$context['points']}
- Steps: {$context['steps_count']}

Create an enhanced title that is more engaging and narrative-driven while clearly indicating what the quest involves. The title should inspire action and hint at the adventure or achievement ahead.

Return ONLY the title text without quotes or any formatting. Do not include quotation marks in the response.";
    }

    /**
     * Build description enhancement prompt
     */
    private function buildDescriptionPrompt(Quest $quest, array $context): string
    {
        return "Transform this quest description into an engaging narrative without any prefixes or labels.

Original Quest: {$quest->name}
Original Description: {$quest->description}

Requirements:
- Write a compelling narrative description that captures the essence of this quest
- Remove any existing prefixes like 'Title:', 'Description:', etc.
- Make it engaging and adventure-focused
- Keep the core functionality and requirements intact
- Write in a narrative style for blockchain/Web3 context
- Return ONLY the clean narrative description, no formatting, no prefixes

Example of good output:
'In the ever-evolving realm of Apex Fusion, a new challenge beckons...'

Generate the narrative description now:";
    }

    /**
     * Build title enhancement prompt
     */
    private function buildTitlePrompt(Quest $quest, array $context): string
    {
        return "Create an enhanced quest title that's engaging and narrative-driven.

Original Quest: {$quest->name}
Context: Blockchain/Web3 ecosystem
Theme: Adventure and achievement

Requirements:
- Transform the basic quest name into something more engaging
- Keep it concise but evocative (2-8 words)
- Make it sound like an adventure or mission
- Don't use any prefixes or labels like 'Title:', 'Enhanced:', etc.
- Return ONLY the title text, nothing else

Examples of good outputs:
'Odyssey Initiation: The Blockchain Trailblazer'
'Staking Mastery: Prime Network Pioneer'
'DApp Integration: Mainnet Conquest'

Generate the enhanced title now:";
    }

    private function buildIntroductionPrompt(Quest $quest, array $context): string
    {
        return "Create an engaging quest introduction for: \"{$quest->name}\"

Context: {$quest->description}

This introduction should:
- Hook the user's attention in the first sentence
- Paint a picture of what awaits them
- Connect to their personal journey and growth
- Build anticipation for the experience ahead
- Use immersive, adventure-like language

Write 2-3 sentences that make them excited to start.";
    }

    private function buildCompletionPrompt(Quest $quest, array $context): string
    {
        return "Create a completion celebration for quest: \"{$quest->name}\"

Quest completed involves: {$quest->description}
Points earned: {$context['points']}
Badge type: {$context['badge_type']}

Write a celebration message that:
- Recognizes their specific achievement
- Highlights the skills/knowledge gained
- Connects this accomplishment to their broader journey
- Makes them feel proud and accomplished
- Hints at future opportunities

Keep it warm, personal, and motivating (2-3 sentences).";
    }

    private function buildStepEnhancementPrompt($step, Quest $quest, array $context): string
    {
        return "Enhance this quest step:

Step name: \"{$step->name}\"
Step description: \"{$step->description}\"

Quest context: \"{$quest->name}\" - {$quest->description}

Respond with EXACTLY this format (no additional text or prefixes):

STEP_NAME: [enhanced step name - clear but more engaging, no quotes]
STEP_DESCRIPTION: [enhanced description with narrative context and clear instructions]

Make the step feel like a meaningful part of the quest journey while keeping instructions clear and actionable.";
    }

    /**
     * Build step description enhancement prompt
     */
    private function buildStepDescriptionPrompt($step, Quest $quest, array $context): string
    {
        return "Enhance this quest step description to be more engaging and clear.

Quest: {$quest->name}
Step: {$step->name}
Original Description: {$step->description}

Requirements:
- Make the step description more engaging and motivational
- Keep it clear and actionable
- Remove any prefixes like 'Step:', 'Description:', etc.
- Return ONLY the enhanced description

Generate the enhanced step description now:";
    }

    /**
     * Build step title enhancement prompt
     */
    private function buildStepTitlePrompt($step, Quest $quest, array $context): string
    {
        return "Create an enhanced title for this quest step.

Quest: {$quest->name}
Original Step Name: {$step->name}

Requirements:
- Make the step name more engaging and clear
- Keep it concise (2-6 words)
- Make it action-oriented
- Don't use prefixes like 'Step:', 'Enhanced:', etc.
- Return ONLY the enhanced step name

Generate the enhanced step name now:";
    }

    /**
     * Call OpenAI API with error handling and caching
     */
    private function callOpenAI(array $payload): array
    {
        $cacheKey = 'ai_content_' . md5(json_encode($payload));
        
        return Cache::remember($cacheKey, now()->addHours(24), function () use ($payload) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->openaiApiKey,
                    'Content-Type' => 'application/json'
                ])->withoutVerifying()->timeout(30)->post($this->baseUrl . '/chat/completions', $payload);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::error('OpenAI API Error', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return ['choices' => [['message' => ['content' => '']]]];
            } catch (\Exception $e) {
                Log::error('OpenAI API Exception', [
                    'error' => $e->getMessage(),
                    'payload' => $payload
                ]);

                return ['choices' => [['message' => ['content' => '']]]];
            }
        });
    }

    /**
     * Helper methods for text extraction
     */
    private function extractStepName(string $content): string
    {
        if (preg_match('/STEP_NAME:\s*(.+)$/m', $content, $matches)) {
            return trim($matches[1]);
        }
        // Fallback patterns
        if (preg_match('/Enhanced step name:\s*"([^"]+)"/', $content, $matches)) {
            return $matches[1];
        }
        if (preg_match('/1\.\s*([^\n]+)/', $content, $matches)) {
            return trim($matches[1]);
        }
        return '';
    }

    private function extractStepDescription(string $content): string
    {
        if (preg_match('/STEP_DESCRIPTION:\s*(.+)$/s', $content, $matches)) {
            return trim($matches[1]);
        }
        // Fallback patterns
        if (preg_match('/Enhanced description:\s*(.+)$/s', $content, $matches)) {
            return trim($matches[1]);
        }
        if (preg_match('/2\.\s*(.+)$/s', $content, $matches)) {
            return trim($matches[1]);
        }
        return '';
    }

    /**
     * Generate badge story and meaning
     */
    private function generateBadgeStory(Quest $quest, array $context): string
    {
        $prompt = "Create a story for the badge earned from quest: \"{$quest->name}\"

Quest description: {$quest->description}
Badge type: {$context['badge_type']}
Points earned: {$context['points']}

Write a short story (2-3 sentences) that explains:
- What this badge represents
- The significance of earning it
- How it connects to the user's journey in Apex Fusion

Make it meaningful and personal, like the badge has a story to tell.";

        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => "You create meaningful stories for achievement badges that make users feel their accomplishments matter."],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 200,
            'temperature' => 0.7
        ]);

        return trim($response['choices'][0]['message']['content'] ?? '');
    }

    private function generateStepHint($step, array $context): string
    {
        // Generate motivational hint for step
        return "You're making great progress! This step brings you closer to mastering " . $context['quest_type'] . " skills.";
    }

    private function assessDifficulty(Quest $quest, array $context): array
    {
        return [
            'estimated_time' => $quest->steps->count() * 5, // 5 min per step estimate
            'complexity_level' => $quest->steps->count() <= 3 ? 'Beginner' : ($quest->steps->count() <= 6 ? 'Intermediate' : 'Advanced'),
            'skill_requirements' => ['Basic blockchain knowledge', 'Wallet usage'],
            'technical_depth' => $quest->is_team_quest ? 'Collaborative' : 'Individual'
        ];
    }

    private function calculateEngagementScore(Quest $quest, array $context): float
    {
        $score = 5.0; // Base score
        
        // Calculate total points from quest activities
        $totalPoints = $quest->questActivities()->sum('quest_activity_quest.weight');
        
        // Adjust based on various factors
        if ($quest->steps->count() > 3 && $quest->steps->count() <= 6) $score += 1.0;
        if ($totalPoints >= 1000) $score += 0.5;
        if ($quest->is_team_quest) $score += 0.5;
        if (strlen($quest->description) > 100) $score += 0.5;

        return min(10.0, $score);
    }

    private function storeEnhancementMetadata(Quest $quest, array $enhancements, array $context): void
    {
        // Store enhancement data for future reference and improvement
        Cache::put(
            "quest_enhancement_{$quest->id}", 
            [
                'enhancements' => $enhancements,
                'context' => $context,
                'generated_at' => now(),
                'version' => '1.0'
            ], 
            now()->addDays(30)
        );
    }

    /**
     * Clean AI response from quotes, prefixes and unwanted characters
     */
    private function cleanAIResponse(string $content): string
    {
        // Remove common prefixes that AI might add
        $prefixes = [
            'Title: ',
            'Enhanced Title: ',
            'Description: ',
            'Enhanced Description: ',
            'Step: ',
            'Enhanced Step: ',
            'Narrative: ',
            'Enhanced: ',
            'Quest: ',
            'Enhanced Quest: ',
        ];

        $cleaned = trim($content);
        
        // Remove prefixes (case insensitive)
        foreach ($prefixes as $prefix) {
            if (stripos($cleaned, $prefix) === 0) {
                $cleaned = substr($cleaned, strlen($prefix));
                break;
            }
        }

        // Remove quotes from start and end
        $cleaned = trim($cleaned, '"\'');
        
        // Remove extra whitespace
        $cleaned = trim($cleaned);
        
        // Remove multiple consecutive spaces
        $cleaned = preg_replace('/\s+/', ' ', $cleaned);

        return $cleaned;
    }
} 