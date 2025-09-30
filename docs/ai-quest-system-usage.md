# 🤖 AI Quest Enhancement System - Usage Guide

## Overview

The AI Quest Enhancement System brings automated content generation and image creation to your quest management workflow. With just a few commands, you can enhance existing quests with compelling narratives and generate new daily quests automatically.

## 🚀 Quick Start

### Prerequisites

1. **OpenAI API Key**: Add to your `.env` file:
```bash
OPENAI_API_KEY=your_openai_api_key_here
OPENAI_ORGANIZATION=your_org_id (optional)
```

2. **Storage Setup**: Ensure `storage/app/public` is linked:
```bash
php artisan storage:link
```

### Basic Commands

#### Enhance Existing Quests
```bash
# Enhance all unenhanced quests
php artisan reputation:quests-enhance

# Enhance specific quests with images
php artisan reputation:quests-enhance --quest=1,2,3 --generate-images

# Preview what would be enhanced
php artisan reputation:quests-enhance --dry-run
```

#### Generate Daily Quest
```bash
# Generate today's quest
php artisan reputation:quests-generate-daily

# Preview without saving
php artisan reputation:quests-generate-daily --preview

# Generate specific type of quest
php artisan reputation:quests-generate-daily --template=wallet --difficulty=2
```

## 📋 Detailed Command Reference

### `quests:enhance` Command

**Purpose**: Enhance existing quests with AI-generated narratives, descriptions, and optional images.

**Syntax**:
```bash
php artisan reputation:quests-enhance [options]
```

**Options**:
- `--quest=ID,ID,...` - Enhance specific quest IDs
- `--batch-size=N` - Process N quests at a time (default: 5)
- `--generate-images` - Generate AI cover images and badges
- `--force` - Re-enhance already enhanced quests
- `--dry-run` - Show what would be enhanced without changes

**Examples**:
```bash
# Enhance the first 10 unenhanced quests
php artisan reputation:quests-enhance --batch-size=10

# Force re-enhancement of all quests with image generation
php artisan reputation:quests-enhance --force --generate-images

# Test run to see what would be enhanced
php artisan reputation:quests-enhance --dry-run
```

**What Gets Enhanced**:
- ✨ **Enhanced Title**: More engaging, narrative-driven titles
- 📖 **Narrative Description**: Story-driven quest descriptions
- 🎭 **Engaging Introduction**: Hook users from the first sentence
- 🎉 **Completion Celebration**: Satisfying achievement messages
- 👤 **Step Narratives**: Enhanced individual step descriptions
- 🏆 **Badge Story**: Meaningful stories for achievement badges
- 📊 **Difficulty Assessment**: Automatic difficulty and time estimates
- ⭐ **Engagement Score**: AI-calculated engagement potential

### `quests:generate-daily` Command

**Purpose**: Generate a new daily quest using AI and templates.

**Syntax**:
```bash
php artisan reputation:quests-generate-daily [options]
```

**Options**:
- `--template=TYPE` - Force specific template (wallet|staking|social|technical|general)
- `--difficulty=N` - Set difficulty level (1-5)
- `--points=N` - Set specific point reward
- `--preview` - Generate and show preview without saving
- `--force` - Generate even if today's quest exists

**Examples**:
```bash
# Generate random daily quest
php artisan reputation:quests-generate-daily

# Generate a social media quest
php artisan reputation:quests-generate-daily --template=social --difficulty=2

# Preview what would be generated
php artisan reputation:quests-generate-daily --preview

# Generate hard technical quest
php artisan reputation:quests-generate-daily --template=technical --difficulty=4 --points=2000
```

**Quest Templates**:
- 🔐 **Wallet** (25%): Basic wallet operations, connections, transactions
- 🥩 **Staking** (20%): Delegation, pool research, staking rewards
- 🌐 **Social** (30%): Community engagement, content creation, sharing
- ⚙️ **Technical** (15%): Development challenges, documentation, coding
- 📚 **General** (10%): Blockchain education, concept learning

## 🎨 AI Image Generation

### Generated Image Types

1. **Quest Cover Images**
   - High-quality 1024x1024 artwork
   - Quest-specific visual themes
   - Apex Fusion color scheme
   - Stored in `storage/app/public/ai_generated/quest_covers/`

2. **Badge Artwork**
   - Achievement badge designs
   - Rarity-based styling (points determine tier)
   - Various badge types (regular, NFT, soulbound)
   - Stored in `storage/app/public/ai_generated/badge_artwork/`

3. **NFT Artwork** (High-value quests)
   - Premium collectible artwork
   - Generated for quests ≥1500 points with NFT badge type
   - Includes metadata for blockchain minting
   - Stored in `storage/app/public/ai_generated/nft_artwork/`

### Image Generation Tips

- Images are cached for 7 days to avoid regeneration costs
- Failed image generation doesn't stop quest creation
- High-resolution images suitable for web and print use
- All images exclude text/watermarks for maximum flexibility

## 📊 Enhanced Content Structure

### Enhanced Quest Data

Enhanced quests get the following additional data structure stored in cache:

```php
[
    'quest_id' => 123,
    'enhancements' => [
        'enhanced_title' => 'Forge Your Digital Identity',
        'narrative_description' => 'In the vast digital frontier...',
        'engaging_introduction' => 'Your journey begins now...',
        'completion_celebration' => 'Congratulations, pioneer!...',
        'step_narratives' => [
            'step_id' => [
                'enhanced_name' => 'Connect Your Digital Wallet',
                'enhanced_description' => 'Establish your presence...'
            ]
        ],
        'badge_story' => 'This badge represents your first step...',
        'difficulty_assessment' => [
            'estimated_time' => 15,
            'complexity_level' => 'Beginner',
            'skill_requirements' => ['Basic blockchain knowledge']
        ],
        'engagement_score' => 7.8
    ],
    'enhanced_at' => '2024-01-15 10:30:00',
    'version' => '1.0'
]
```

### Accessing Enhanced Content

```php
// Get enhanced content for a quest
$enhancements = Cache::get("quest_enhancements_{$questId}");

// Check if quest has been enhanced
$isEnhanced = Cache::has("quest_enhancements_{$questId}");

// Get list of enhanced quest IDs
$enhancedIds = Cache::get('enhanced_quest_ids', []);
```

## 🔄 Daily Quest Automation

### Setting Up Automated Daily Quests

Add to your cron schedule in `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Generate daily quest every morning at 6 AM
    $schedule->command('quests:generate-daily')
             ->dailyAt('06:00')
             ->withoutOverlapping()
             ->runInBackground();
}
```

### Quest Distribution Logic

**Template Probability**:
- Social Media (30%) - High engagement, community building
- Wallet Operations (25%) - Essential blockchain skills
- Staking/Delegation (20%) - Network participation
- Technical Challenges (15%) - Advanced users
- General Education (10%) - Foundational knowledge

**Difficulty Distribution**:
- Level 1 (40%) - Easy, accessible to all users
- Level 2 (30%) - Medium-easy, slight challenge
- Level 3 (20%) - Medium, balanced difficulty
- Level 4 (8%) - Hard, for experienced users
- Level 5 (2%) - Expert, mastery challenges

**Point Rewards**:
- Level 1: 500 ± 20% points
- Level 2: 750 ± 20% points
- Level 3: 1000 ± 20% points
- Level 4: 1500 ± 20% points
- Level 5: 2000 ± 20% points

## 🎯 Best Practices

### Cost Management

1. **Use Caching**: AI responses are cached for 24 hours (content) and 7 days (images)
2. **Batch Operations**: Process quests in batches to respect rate limits
3. **Selective Enhancement**: Use `--quest` option for specific quests
4. **Preview Mode**: Always test with `--preview` first

### Quality Assurance

1. **Review Generated Content**: Check AI output for accuracy and brand alignment
2. **Monitor Costs**: Track OpenAI API usage and costs
3. **Backup Originals**: Original quest data is preserved
4. **Test Thoroughly**: Use `--dry-run` and `--preview` options

### Integration Tips

1. **Nova Admin Integration**: Enhanced content can be viewed in Laravel Nova
2. **Frontend Display**: Access enhanced content via cache keys
3. **API Endpoints**: Create endpoints to serve enhanced content
4. **User Experience**: Use enhanced introductions and celebrations in UI

## 🔧 Troubleshooting

### Common Issues

**OpenAI API Errors**:
```bash
# Check API key configuration
php artisan config:clear
echo $OPENAI_API_KEY

# Test API connectivity
php artisan tinker
> config('services.openai.api_key')
```

**Image Generation Failures**:
```bash
# Check storage permissions
ls -la storage/app/public/
mkdir -p storage/app/public/ai_generated
chmod 755 storage/app/public/ai_generated
```

**Cache Issues**:
```bash
# Clear all caches
php artisan cache:clear
php artisan config:clear

# Check specific quest enhancement
php artisan tinker
> Cache::get('quest_enhancements_1')
```

### Performance Optimization

1. **Rate Limiting**: Built-in delays between batches
2. **Timeout Handling**: 30-60 second timeouts for API calls
3. **Error Recovery**: Graceful handling of API failures
4. **Memory Management**: Process in small batches to avoid memory issues

## 📈 Monitoring and Analytics

### Generated Content Tracking

- Enhanced quest IDs stored in cache
- Generation metadata preserved
- Performance metrics available
- Error logs in Laravel log files

### Usage Statistics

```bash
# Count enhanced quests
php artisan tinker
> count(Cache::get('enhanced_quest_ids', []))

# List recent daily quests
> collect(range(0, 7))->map(fn($i) => Cache::get('daily_quest_' . now()->subDays($i)->format('Y-m-d')))
```

## 🔐 Security Considerations

1. **API Key Protection**: Store OpenAI keys securely in environment variables
2. **Content Validation**: AI-generated content is cached but can be reviewed
3. **Rate Limiting**: Built-in protections against API abuse
4. **Error Handling**: Secure error logging without exposing sensitive data

---

## Next Steps

1. **Set up OpenAI API key** in your environment
2. **Test with preview commands** to see AI capabilities
3. **Enhance a few existing quests** to evaluate quality
4. **Generate sample daily quests** to test automation
5. **Set up cron scheduling** for automated daily generation
6. **Monitor costs and usage** as you scale up

This system transforms your quest management from manual content creation to AI-powered automation, while maintaining quality and brand consistency. Start small, test thoroughly, and scale gradually! 🚀 