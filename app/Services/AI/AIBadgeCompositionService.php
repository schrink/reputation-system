<?php

namespace App\Services\AI;

use App\Models\Quest;
use App\Models\BadgeElement;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class AIBadgeCompositionService
{
    private string $openaiApiKey;
    private string $baseUrl = 'https://api.openai.com/v1';

    public function __construct()
    {
        $this->openaiApiKey = config('services.openai.api_key');
    }

    /**
     * Intelligently compose badge elements for a quest using AI
     */
    public function composeBadgeForQuest(Quest $quest, array $options = []): ?array
    {
        $cacheKey = 'ai_badge_composition_' . $quest->id;
        
        return Cache::remember($cacheKey, now()->addDays(7), function () use ($quest, $options) {
            try {
                // Get available badge elements
                $backgrounds = BadgeElement::where('type', 'background')->get();
                $figures = BadgeElement::where('type', 'figure')->get();

                if ($backgrounds->isEmpty() || $figures->isEmpty()) {
                    Log::warning('Insufficient badge elements for AI composition', [
                        'backgrounds' => $backgrounds->count(),
                        'figures' => $figures->count()
                    ]);
                    return null;
                }

                // Use AI to select best combination
                $composition = $this->selectBestBadgeComposition($quest, $backgrounds, $figures, $options);
                
                if ($composition) {
                    // By default, generate textless badges (background + figure only)
                    // If explicitly requested via options['with_text'], add text composition
                    if (!empty($options['with_text'])) {
                        $textComposition = $this->generateBadgeText($quest, $composition, $options);
                        return array_merge($composition, $textComposition);
                    }

                    // Provide sensible defaults for positions/scales without any text
                    return array_merge($composition, [
                        'text' => '',
                        'text_color' => '#FFFFFF',
                        'text_glow_color' => '#000000',
                        'text_glow_amount' => 0,
                        'text_scale' => 0,
                        'text_position' => ['x' => 0, 'y' => 0],
                        'figure_position' => 50, // center the figure
                        'figure_scale' => 100
                    ]);
                }

                return null;

            } catch (\Exception $e) {
                Log::error('AI Badge Composition failed', [
                    'quest_id' => $quest->id,
                    'error' => $e->getMessage()
                ]);
                return null;
            }
        });
    }

    /**
     * Use AI to select the best background and figure combination
     */
    private function selectBestBadgeComposition(Quest $quest, $backgrounds, $figures, array $options): ?array
    {
        $prompt = $this->buildCompositionPrompt($quest, $backgrounds, $figures, $options);
        
        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                [
                    'role' => 'system', 
                    'content' => 'You are a badge design expert who selects the perfect combination of background and figure elements for achievement badges. Respond with valid JSON only.'
                ],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 300,
            'temperature' => 0.3
        ]);

        $content = $response['choices'][0]['message']['content'] ?? '';
        
        // Parse AI response
        if (preg_match('/\{.*\}/s', $content, $matches)) {
            $parsed = json_decode($matches[0], true);
            
            if ($parsed && isset($parsed['background_id'], $parsed['figure_id'])) {
                // Validate that the selected elements exist
                $background = $backgrounds->firstWhere('id', $parsed['background_id']);
                $figure = $figures->firstWhere('id', $parsed['figure_id']);
                
                if ($background && $figure) {
                    return [
                        'background_id' => $background->id,
                        'figure_id' => $figure->id,
                        'reasoning' => $parsed['reasoning'] ?? 'AI-selected optimal combination'
                    ];
                }
            }
        }

        // Fallback: smart selection based on quest properties
        return $this->fallbackBadgeSelection($quest, $backgrounds, $figures);
    }

    /**
     * Build prompt for AI badge composition
     */
    private function buildCompositionPrompt(Quest $quest, $backgrounds, $figures, array $options): string
    {
        $questType = $quest->questType?->name ?? 'General';
        
        // Calculate total points from quest activities (quest_activity_quest.weight)
        $points = $quest->questActivities()->sum('quest_activity_quest.weight');
        
        // Build background options
        $backgroundList = $backgrounds->map(function ($bg) {
            return "ID {$bg->id}: {$bg->name}";
        })->join(', ');
        
        // Build figure options  
        $figureList = $figures->map(function ($fig) {
            return "ID {$fig->id}: {$fig->name}";
        })->join(', ');

        $prompt = "Select the perfect badge elements for this quest:

QUEST DETAILS:
- Name: \"{$quest->name}\"
- Description: \"{$quest->description}\"
- Type: {$questType}
- Points: {$points}
- Badge Type: " . ($quest->badge_type ?? 'badge') . "

AVAILABLE BACKGROUNDS:
{$backgroundList}

AVAILABLE FIGURES:
{$figureList}

SELECTION CRITERIA:
- Background should match the quest theme and importance level
- Figure should represent the main achievement/activity
- Higher point values deserve more prestigious combinations
- Consider the quest type and target audience

Respond with JSON in this exact format:
{
    \"background_id\": [selected_background_id],
    \"figure_id\": [selected_figure_id],
    \"reasoning\": \"Brief explanation of why this combination works\"
}";

        return $prompt;
    }

    /**
     * Generate appropriate badge text and styling
     */
    private function generateBadgeText(Quest $quest, array $composition, array $options): array
    {
        // Calculate total points from quest activities (quest_activity_quest.weight)
        $points = $quest->questActivities()->sum('quest_activity_quest.weight');
        
        $prompt = "Create badge text and styling for this quest:

Quest: \"{$quest->name}\"
Points: {$points}
Badge Type: " . ($quest->badge_type ?? 'badge') . "

Requirements:
- Text should be 1-3 words maximum
- Should capture the essence of the achievement
- Consider the points value for text prestige
- Suggest appropriate text color and glow

Respond with JSON:
{
    \"text\": \"Badge text (1-3 words)\",
    \"text_color\": \"#FFFFFF\",
    \"text_glow_color\": \"#color\",
    \"text_glow_amount\": 10,
    \"text_scale\": 100,
    \"text_position\": {\"x\": 50, \"y\": 75}
}";

        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You create concise, impactful badge text that captures achievements. Respond with valid JSON only.'
                ],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 200,
            'temperature' => 0.4
        ]);

        $content = $response['choices'][0]['message']['content'] ?? '';
        
        if (preg_match('/\{.*\}/s', $content, $matches)) {
            $parsed = json_decode($matches[0], true);
            if ($parsed) {
                return [
                    'text' => $parsed['text'] ?? $quest->badge_name ?? 'Achievement',
                    'text_color' => $parsed['text_color'] ?? '#FFFFFF',
                    'text_glow_color' => $parsed['text_glow_color'] ?? '#FFD700',
                    'text_glow_amount' => $parsed['text_glow_amount'] ?? 8,
                    'text_scale' => $parsed['text_scale'] ?? 100,
                    'text_position' => $parsed['text_position'] ?? ['x' => 50, 'y' => 75],
                    'figure_position' => 35, // Position figure higher when text is present
                    'figure_scale' => 80     // Slightly smaller figure to make room for text
                ];
            }
        }

        // Fallback text composition
        return $this->fallbackTextComposition($quest);
    }

    /**
     * Fallback badge selection using rule-based logic
     */
    private function fallbackBadgeSelection(Quest $quest, $backgrounds, $figures): array
    {
        // Simple rule-based selection
        $questName = strtolower($quest->name);
        
        // Calculate total points from quest activities (quest_activity_quest.weight)
        $points = $quest->questActivities()->sum('quest_activity_quest.weight');
        
        // Background selection based on points (rarity)
        $backgroundIndex = min(floor($points / 500), $backgrounds->count() - 1);
        $background = $backgrounds->skip($backgroundIndex)->first() ?? $backgrounds->first();
        
        // Figure selection based on quest content
        $figure = $figures->first(); // Default
        
        foreach ($figures as $fig) {
            $figName = strtolower($fig->name);
            
            if ((str_contains($questName, 'wallet') && str_contains($figName, 'wallet')) ||
                (str_contains($questName, 'stake') && str_contains($figName, 'stake')) ||
                (str_contains($questName, 'social') && str_contains($figName, 'social')) ||
                (str_contains($questName, 'technical') && str_contains($figName, 'tech'))) {
                $figure = $fig;
                break;
            }
        }

        return [
            'background_id' => $background->id,
            'figure_id' => $figure->id,
            'reasoning' => 'Rule-based fallback selection'
        ];
    }

    /**
     * Fallback text composition
     */
    private function fallbackTextComposition(Quest $quest): array
    {
        // Calculate total points from quest activities (quest_activity_quest.weight)
        $points = $quest->questActivities()->sum('quest_activity_quest.weight');
        
        // Determine text color based on points
        if ($points >= 2000) {
            $textColor = '#FFD700'; // Gold
            $glowColor = '#FFA500'; // Orange glow
        } elseif ($points >= 1000) {
            $textColor = '#C0C0C0'; // Silver
            $glowColor = '#87CEEB'; // Sky blue glow
        } else {
            $textColor = '#CD7F32'; // Bronze
            $glowColor = '#FF6347'; // Tomato glow
        }

        return [
            'text' => $quest->badge_name ?? 'Achievement',
            'text_color' => $textColor,
            'text_glow_color' => $glowColor,
            'text_glow_amount' => 10,
            'text_scale' => 100,
            'text_position' => ['x' => 50, 'y' => 75],
            'figure_position' => 35,
            'figure_scale' => 80
        ];
    }

    /**
     * Apply the composed badge to a quest
     */
    public function applyBadgeComposition(Quest $quest, array $composition): bool
    {
        try {
            // Update quest badge data with the new composition
            $quest->update(['badge' => $composition]);
            
            // The Quest model's generateBadge() method will be triggered automatically
            // via the model's saved() event, which renders the final badge image
            
            Log::info('Badge composition applied successfully', [
                'quest_id' => $quest->id,
                'composition' => $composition
            ]);
            
            return true;
            
        } catch (\Exception $e) {
            Log::error('Failed to apply badge composition', [
                'quest_id' => $quest->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Get badge composition for quest (without applying)
     */
    public function getBadgeComposition(Quest $quest, array $options = []): ?array
    {
        return $this->composeBadgeForQuest($quest, $options);
    }

    /**
     * Call OpenAI API
     */
    private function callOpenAI(array $payload): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->openaiApiKey,
            'Content-Type' => 'application/json'
        ])->withoutVerifying()->timeout(30)->post($this->baseUrl . '/chat/completions', $payload);

        if (!$response->successful()) {
            throw new \Exception('OpenAI API call failed: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Preview badge composition without applying
     */
    public function previewBadgeComposition(Quest $quest, array $options = []): ?array
    {
        $composition = $this->composeBadgeForQuest($quest, $options);
        
        if ($composition) {
            // Add element details for preview
            $background = BadgeElement::find($composition['background_id']);
            $figure = BadgeElement::find($composition['figure_id']);
            
            $composition['background_name'] = $background?->name;
            $composition['figure_name'] = $figure?->name;
            $composition['background_url'] = $background?->url;
            $composition['figure_url'] = $figure?->url;
        }
        
        return $composition;
    }
} 