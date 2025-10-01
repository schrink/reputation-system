<?php

namespace App\Services\AI;

use App\Models\Quest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AIImageGenerationService
{
    private string $openaiApiKey;
    private string $baseUrl = 'https://api.openai.com/v1';

    public function __construct()
    {
        $this->openaiApiKey = config('services.openai.api_key');
    }

    /**
     * Generate quest cover image using gpt-image-1
     */
    public function generateQuestCover(Quest $quest, array $options = []): ?string
    {
        try {
            $prompt = $this->buildQuestCoverPrompt($quest, $options);
            
            $imageUrl = $this->generateImage($prompt, [
                'size' => '1536x1024', // landscape format
                'quality' => 'medium',
                'background' => 'opaque',
                'output_format' => 'png'
            ]);

            if ($imageUrl) {
                $filePath = $this->downloadAndStoreImage($imageUrl, "quest_covers/quest_{$quest->id}");
                
                if ($filePath) {
                    Log::info('Quest cover image generated successfully', [
                        'quest_id' => $quest->id,
                        'file_path' => $filePath
                    ]);
                }
                
                return $filePath;
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Exception in generateQuestCover', [
                'quest_id' => $quest->id,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Generate achievement badge artwork
     */
    public function generateBadgeArtwork(Quest $quest, array $options = []): ?string
    {
        $prompt = $this->buildBadgePrompt($quest, $options);
        
        $imageUrl = $this->generateImage($prompt, [
            'size' => '1024x1024',
            'quality' => 'medium',
            'background' => 'transparent', // transparent for badges
            'output_format' => 'png'
        ]);

        if ($imageUrl) {
            return $this->downloadAndStoreImage($imageUrl, "badge_artwork/quest_{$quest->id}_badge");
        }

        return null;
    }

    /**
     * Generate NFT artwork for special achievements
     */
    public function generateNFTArtwork(Quest $quest, array $metadata = []): ?array
    {
        $prompt = $this->buildNFTPrompt($quest, $metadata);
        
        $imageUrl = $this->generateImage($prompt, [
            'size' => '1024x1024',
            'quality' => 'medium', // Changed from 'high' to 'medium' to avoid timeouts
            'background' => 'opaque',
            'output_format' => 'png'
        ]);

        if ($imageUrl) {
            $storedPath = $this->downloadAndStoreImage($imageUrl, "nft_artwork/quest_{$quest->id}_nft");
            
            return [
                'image_url' => $storedPath,
                'prompt_used' => $prompt,
                'metadata' => $metadata,
                'generated_at' => now(),
                'quest_id' => $quest->id
            ];
        }

        return null;
    }

    /**
     * Generate quest step illustration
     */
    public function generateStepIllustration($step, Quest $quest, array $options = []): ?string
    {
        $prompt = $this->buildStepIllustrationPrompt($step, $quest, $options);
        
        $imageUrl = $this->generateImage($prompt, [
            'size' => '1024x1024',
            'quality' => 'medium',
            'background' => 'auto',
            'output_format' => 'png'
        ]);

        if ($imageUrl) {
            return $this->downloadAndStoreImage($imageUrl, "step_illustrations/step_{$step->id}");
        }

        return null;
    }

    /**
     * Build quest cover image prompt
     */
    private function buildQuestCoverPrompt(Quest $quest, array $options): string
    {
        $questType = $quest->questType?->name ?? 'General';
        $theme = $options['visual_theme'] ?? 'futuristic blockchain';
        $style = $options['art_style'] ?? 'digital art, professional, clean';

        $basePrompt = "Create a stunning quest cover image for '{$quest->name}'. ";
        
        // Add quest-specific elements based on type and content
        if (str_contains(strtolower($quest->name), 'wallet')) {
            $basePrompt .= "Features digital wallet, cryptocurrency, secure connections. ";
        } elseif (str_contains(strtolower($quest->name), 'stake') || str_contains(strtolower($quest->name), 'delegate')) {
            $basePrompt .= "Features staking rewards, delegation, network participation. ";
        } elseif (str_contains(strtolower($quest->name), 'social') || str_contains(strtolower($quest->name), 'community')) {
            $basePrompt .= "Features community, social connections, collaboration. ";
        } elseif (str_contains(strtolower($questType), 'technical')) {
            $basePrompt .= "Features code, development, technical mastery. ";
        } else {
            $basePrompt .= "Features achievement, growth, progress symbols. ";
        }

        $basePrompt .= "Color scheme: deep blues, electric greens, and gold accents. ";
        $basePrompt .= "Style: {$style}, {$theme} aesthetic. ";
        $basePrompt .= "Composition: centered focal point, dynamic energy, inspiring and adventurous mood. ";
        $basePrompt .= "No text or words in the image.";

        return $basePrompt;
    }

    /**
     * Build badge artwork prompt
     */
    private function buildBadgePrompt(Quest $quest, array $options): string
    {
        $badgeType = $quest->badge_type ?? 'badge';
        
        // Calculate total points from quest activities (quest_activity_quest.weight)
        $points = $quest->questActivities()->sum('quest_activity_quest.weight');
        
        $basePrompt = "Create a distinctive achievement badge for '{$quest->name}'. ";
        
        // Badge rarity based on points
        if ($points >= 2000) {
            $basePrompt .= "Legendary tier: platinum and diamond elements, divine glow, supreme quality. ";
        } elseif ($points >= 1500) {
            $basePrompt .= "Epic tier: gold and crystal elements, radiant glow, premium quality. ";
        } elseif ($points >= 1000) {
            $basePrompt .= "Rare tier: silver and sapphire elements, bright glow, high quality. ";
        } else {
            $basePrompt .= "Common tier: bronze and copper elements, warm glow, solid quality. ";
        }

        // Badge shape and style
        if ($badgeType === 'nft') {
            $basePrompt .= "Hexagonal or octagonal shape, NFT-style with blockchain motifs. ";
        } elseif ($badgeType === 'soulbound') {
            $basePrompt .= "Shield or crest shape, permanent binding symbols, soul connection themes. ";
        } else {
            $basePrompt .= "Classic circular badge with ornate border. ";
        }

        $basePrompt .= "Central symbol representing the quest achievement. ";
        $basePrompt .= "Style: professional, detailed, game-quality badge design. ";
        $basePrompt .= "Background: subtle, doesn't compete with main design. ";
        $basePrompt .= "No text in the image.";

        return $basePrompt;
    }

    /**
     * Build NFT artwork prompt
     */
    private function buildNFTPrompt(Quest $quest, array $metadata): string
    {
        $basePrompt = "Create unique NFT artwork for the achievement '{$quest->name}'. ";
        
        $basePrompt .= "Style: high-quality digital art, collectible NFT aesthetic. ";
        $basePrompt .= "Theme: blockchain achievement, personal growth, Apex Fusion ecosystem. ";
        
        // Add quest-specific symbolism
        if (str_contains(strtolower($quest->name), 'prime')) {
            $basePrompt .= "Prime network elements, cardinal red accents, foundational symbols. ";
        } elseif (str_contains(strtolower($quest->name), 'vector')) {
            $basePrompt .= "Vector network elements, electric blue accents, connection symbols. ";
        } elseif (str_contains(strtolower($quest->name), 'nexus')) {
            $basePrompt .= "Nexus network elements, golden accents, bridge symbols. ";
        }

        $basePrompt .= "Composition: centered subject, premium quality, collectible value. ";
        $basePrompt .= "Color palette: rich, vibrant, with metallic accents. ";
        $basePrompt .= "Mood: triumphant, prestigious, valuable. ";
        $basePrompt .= "No text or watermarks.";

        return $basePrompt;
    }

    /**
     * Build step illustration prompt
     */
    private function buildStepIllustrationPrompt($step, Quest $quest, array $options): string
    {
        $basePrompt = "Create an instructional illustration for the quest step '{$step->name}'. ";
        
        // Add step-specific visual guidance
        if (str_contains(strtolower($step->name), 'connect')) {
            $basePrompt .= "Shows connection process, linking elements, secure handshake symbols. ";
        } elseif (str_contains(strtolower($step->name), 'verify')) {
            $basePrompt .= "Shows verification process, checkmarks, validation symbols. ";
        } elseif (str_contains(strtolower($step->name), 'submit')) {
            $basePrompt .= "Shows submission process, upload symbols, completion indicators. ";
        } else {
            $basePrompt .= "Shows the action described in the step clearly and helpfully. ";
        }

        $basePrompt .= "Style: clean, instructional, user-friendly illustration. ";
        $basePrompt .= "Color scheme: consistent with Apex Fusion branding. ";
        $basePrompt .= "Mood: helpful, clear, encouraging. ";
        $basePrompt .= "No text in the image.";

        return $basePrompt;
    }

    /**
     * Generate image using gpt-image-1 API
     */
    private function generateImage(string $prompt, array $options = []): ?string
    {
        $cacheKey = 'ai_image_' . md5($prompt . serialize($options));
        
        return Cache::remember($cacheKey, now()->addDays(7), function () use ($prompt, $options) {
            try {
                $payload = array_merge([
                    'model' => 'gpt-image-1',
                    'prompt' => $prompt,
                    'n' => 1,
                    'size' => '1024x1024',
                    'quality' => 'medium',
                    'background' => 'auto',
                    'output_format' => 'png',
                    'moderation' => 'auto'
                    // No response_format parameter - gpt-image-1 returns base64 by default
                ], $options);

                // Use longer timeout for high quality images
                $timeout = (isset($options['quality']) && $options['quality'] === 'high') ? 120 : 90;

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->openaiApiKey,
                    'Content-Type' => 'application/json'
                ])->withoutVerifying()->timeout($timeout)->post($this->baseUrl . '/images/generations', $payload);

                if ($response->successful()) {
                    $data = $response->json();
                    
                    // gpt-image-1 returns base64 encoded image in b64_json field
                    if (isset($data['data'][0]['b64_json'])) {
                        return $data['data'][0]['b64_json'];
                    }
                    
                    // Fallback to URL if available (for compatibility)
                    if (isset($data['data'][0]['url'])) {
                        return $data['data'][0]['url'];
                    }
                    
                    return null;
                }

                Log::error('gpt-image-1 API Error', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'prompt' => substr($prompt, 0, 100) . '...'
                ]);

                return null;
            } catch (\Exception $e) {
                Log::error('gpt-image-1 API Exception', [
                    'error' => $e->getMessage(),
                    'prompt' => substr($prompt, 0, 100) . '...'
                ]);

                return null;
            }
        });
    }

    /**
     * Download image from URL and store locally
     */
    private function downloadAndStoreImage(string $imageUrlOrBase64, string $basePath): ?string
    {
        try {
            $filename = $basePath . '_' . time() . '.png';
            $fullPath = 'ai_generated/' . $filename;
            
            // Check if it's base64 encoded data
            if (strpos($imageUrlOrBase64, 'data:') === 0 || strlen($imageUrlOrBase64) > 1000) {
                // It's base64 data
                $imageContent = base64_decode($imageUrlOrBase64);
            } else {
                // It's a URL, download it
                $imageContent = Http::withoutVerifying()->timeout(120)->get($imageUrlOrBase64)->body();
            }
            
            if (Storage::disk('public')->put($fullPath, $imageContent)) {
                Log::info('AI Image stored successfully', [
                    'path' => $fullPath,
                    'size' => strlen($imageContent),
                    'type' => strpos($imageUrlOrBase64, 'data:') === 0 ? 'base64' : 'url'
                ]);
                
                // Return full file path for media library
                return storage_path('app/public/' . $fullPath);
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Failed to download and store AI image', [
                'source' => substr($imageUrlOrBase64, 0, 100) . '...',
                'error' => $e->getMessage()
            ]);

            return null;
        }
    }

    /**
     * Get generation status and metadata
     */
    public function getGenerationMetadata(Quest $quest): array
    {
        $coverExists = Storage::disk('public')->exists("ai_generated/quest_covers/quest_{$quest->id}*");
        $badgeExists = Storage::disk('public')->exists("ai_generated/badge_artwork/quest_{$quest->id}*");
        
        return [
            'quest_id' => $quest->id,
            'has_cover_image' => $coverExists,
            'has_badge_artwork' => $badgeExists,
            'cover_url' => $coverExists ? $this->getLatestImage("quest_covers/quest_{$quest->id}") : null,
            'badge_url' => $badgeExists ? $this->getLatestImage("badge_artwork/quest_{$quest->id}") : null,
            'generation_available' => !empty($this->openaiApiKey)
        ];
    }

    /**
     * Get latest generated image for a pattern
     */
    private function getLatestImage(string $pattern): ?string
    {
        $files = Storage::disk('public')->files('ai_generated');
        $matchingFiles = array_filter($files, fn($file) => str_contains($file, str_replace('/', '_', $pattern)));
        
        if (empty($matchingFiles)) {
            return null;
        }

        // Get the latest file by modification time
        $latestFile = collect($matchingFiles)
            ->map(fn($file) => [
                'file' => $file,
                'time' => Storage::disk('public')->lastModified($file)
            ])
            ->sortByDesc('time')
            ->first();

        return Storage::disk('public')->url($latestFile['file']);
    }

    /**
     * Batch generate images for multiple quests
     */
    public function batchGenerateImages(array $questIds, array $types = ['cover']): array
    {
        $results = [];
        
        foreach ($questIds as $questId) {
            $quest = Quest::with(['questType', 'steps'])->find($questId);
            
            if (!$quest) {
                continue;
            }

            $questResults = ['quest_id' => $questId];
            
            if (in_array('cover', $types)) {
                $questResults['cover_url'] = $this->generateQuestCover($quest);
            }
            
            if (in_array('badge', $types)) {
                $questResults['badge_url'] = $this->generateBadgeArtwork($quest);
            }
            
            if (in_array('nft', $types) && $quest->badge_type === 'nft') {
                $questResults['nft_data'] = $this->generateNFTArtwork($quest);
            }

            $results[] = $questResults;
            
            // Small delay to respect rate limits
            sleep(1);
        }

        return $results;
    }
} 