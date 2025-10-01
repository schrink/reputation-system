# Reputation Scoring System - Detailed Explanation

This document explains in detail how the reputation scoring system works in the Apex Fusion platform.

> **Related Documentation:**  
> - [Local Reputation System](../LOCAL_REPUTATION_SYSTEM.md) - Overview of the new reputation system  
> - [Custom Artisan Commands](ARTISAN_COMMANDS.md) - All custom commands in the project

## System Overview

The reputation system uses **local score calculation** based on user activities recorded in the database. The system supports three main reputation categories:

- **Citizen** (ID: 1) - Basic civic activity - ecosystem and social media
- **Mason** (ID: 2) - Dapp creation and development 
- **Sentinel** (ID: 3) - Security and monitoring

## Database Structure

### Key Tables

#### `reputation_score_categories`
```sql
- id (primary key)
- name (Citizen, Mason, Sentinel)
- identifier (unique string)
- description
- color, color_rgb
- weight (multiplier for category)
```

#### `quest_activities`
```sql
- id (primary key)
- name (activity name)
- identifier (unique string for API)
- reputation_score_category_id (FK)
- weight (0.0 - 1.0, multiplier for activity)
```

#### `quest_activity_logs` **MAIN TABLE**
```sql
- id (primary key)
- user_id (FK)
- quest_id (FK, nullable)
- activity_id (FK)
- reputation_score_category_id (FK)
- weight (decimal 3,2) - copy from quest_activities
- points (integer) - points awarded for this instance
- total_points (decimal) - total points for this activity
- score (decimal 16,8) - calculated score before weight
- weighted_score (decimal 16,8) - final score with weight
- source (quest/universe/manual)
- sent_to_api_at (timestamp, nullable)
- created_at, updated_at
```

#### `quest_activity_quest` (pivot table)
```sql
- quest_id (FK)
- quest_activity_id (FK)  
- weight (integer) - points for this activity in quest
```

## Score Calculation Formula

### Base Formula

```php
$calculatedScore = 1 + (9 * pow($totalPoints, 4)) / (
    pow($totalPoints, 4) + 
    10000 * pow($totalPoints, 3) + 
    100 * pow($totalPoints, 2)
);
```

### Formula Components

1. **Base Score**: `1` - Everyone has a base score of 1
2. **Progression Factor**: `9` - Maximum additional score achievable
3. **Exponential Growth**: `pow($totalPoints, 4)` - Faster growth initially
4. **Diminishing Returns**: Denominator prevents infinite growth

### Weighted Score

```php
$weightedScore = $calculatedScore * $activityWeight;
```

Where `$activityWeight` is the value from `quest_activities.weight` (0.0 - 1.0).

### Formula Graph

```
Score = 1 + 9 * (x⁴ / (x⁴ + 10000x³ + 100x²))

Where x = totalPoints
```

**Curve characteristics:**
- Starts at 1 (base score)
- Rapidly grows to ~5-6 points
- Slowly approaches maximum of 10
- Asymptotic approach to 10

## Score Calculation Process

### 1. Quest Completion Flow

```mermaid
graph TD
    A[User completes Quest] --> B[QuestStateMachine]
    B --> C[ReputationCalculator.calculate]
    C --> D[For each QuestActivity]
    D --> E[Get points from pivot table]
    E --> F[logActivityPoints method]
    F --> G[Calculate total points]
    G --> H[Apply formula]
    H --> I[Apply activity weight]
    I --> J[Create log entry]
    J --> K[Insert to quest_activity_logs]
    K --> L[Cache invalidation]
```

### 2. Detailed Step-by-Step Process

#### Step 1: Points Accumulation
```php
// Sum previous points for this activity
$previousPoints = QuestActivityLog::where('user_id', $userId)
    ->where('activity_id', $activityId)
    ->sum('points');

$totalPoints = $previousPoints + $pointsAwarded;
```

#### Step 2: Score Calculation
```php
// Apply main formula
$calculatedScore = 1 + (9 * pow($totalPoints, 4)) / (
    pow($totalPoints, 4) + 
    10000 * pow($totalPoints, 3) + 
    100 * pow($totalPoints, 2)
);
```

#### Step 3: Weight Application
```php
// Apply activity weight
$activityWeight = $activity->weight ?? 1;
$weightedScore = round($calculatedScore * $activityWeight, 8);
```

#### Step 4: Log Creation
```php
$logData = [
    'user_id' => $userId,
    'quest_id' => $questId,
    'reputation_score_category_id' => $activity->reputation_score_category_id,
    'activity_id' => $activityId,
    'weight' => $activityWeight,
    'points' => $pointsAwarded,
    'total_points' => $totalPoints,
    'score' => round($calculatedScore, 8),
    'weighted_score' => $weightedScore,
    'source' => $source, // 'quest', 'universe', 'manual'
];
```

## Category Score Calculation

**IMPORTANT: As of [DATE], the scoring system has been updated from averaging to summation method.**

### NEW METHOD (Current)

The final score for a category is calculated by **summing weighted points then applying the formula**:

```php
public function calculateCategoryScore(int $userId, int $categoryId): float
{
    // Get all activities for this category
    $activities = QuestActivity::where('reputation_score_category_id', $categoryId)->get();
    
    $totalWeightedPoints = 0;
    
    foreach ($activities as $activity) {
        // Get latest cumulative total_points for this user and activity
        $latestLog = QuestActivityLog::where('user_id', $userId)
            ->where('activity_id', $activity->id)
            ->orderBy('created_at', 'desc')
            ->first();
        $totalPoints = $latestLog ? $latestLog->total_points : 0;

        // Apply activity weight to the points (no category weight - all categories equal)
        $activityWeight = $activity->weight ?? 1;
        $totalWeightedPoints += ($totalPoints * $activityWeight);
    }
    
    // Apply the new formula designed for large numbers
    if ($totalWeightedPoints == 0) {
        return 1.0; // Base score when no points
    }
    
    // Scale down the points then apply the formula  
    $scaledPoints = $totalWeightedPoints / 750; // Scale down by 750 (aligned with production data)
    
    $calculatedScore = 1 + (9 * pow($scaledPoints, 4)) / (
        pow($scaledPoints, 4) + 
        100 * pow($scaledPoints, 3) + 
        10 * pow($scaledPoints, 2)
    );
    
    // Ensure the score doesn't exceed 10
    $calculatedScore = min($calculatedScore, 10.0);
    
    return round($calculatedScore, 8);
}
```

### Key Changes:
- **Weighted Points Summation**: Instead of averaging weighted_score values, we sum all (total_points × activity_weight)
- **Latest cumulative points per activity**: Use the latest log's `total_points` for each activity (not sum across logs)
- **No Category Weights**: All categories are treated equally
- **New Formula**: Designed for large numbers (thousands of points) with scaling (÷ 750)
- **Problem Solved**: Adding new activities no longer reduces existing users' scores

### OLD METHOD (Deprecated)

The previous method calculated the **average of weighted_score values** of all activities in that category:

```php
// OLD - DO NOT USE
foreach ($activities as $activity) {
    $latestLog = QuestActivityLog::where('user_id', $userId)
        ->where('activity_id', $activity->id)
        ->orderBy('created_at', 'desc')
        ->first();
    
    $totalScore += $latestLog ? $latestLog->weighted_score : 1;
}

$averageScore = $activityCount > 0 ? $totalScore / $activityCount : 1;
```

**Why this was problematic**: When new activities were added to a category, the denominator increased, causing all users' scores to decrease automatically.

## Calculation Examples

### NEW SYSTEM Examples

#### Example 1: Citizen Category Calculation

**Scenario:** User has completed multiple quests across 3 activities in Citizen category

```
Activities in Citizen category:
1. Tweet Activity: 8,000 total_points × 0.8 weight = 6,400 weighted_points
2. Discord Activity: 12,000 total_points × 0.9 weight = 10,800 weighted_points  
3. Profile Activity: 5,000 total_points × 0.7 weight = 3,500 weighted_points

Calculation:
- Total Weighted Points = 6,400 + 10,800 + 3,500 = 20,700
- Scaled Points = 20,700 ÷ 750 = 27.6
- Formula: 1 + (9 × 27.6⁴) / (27.6⁴ + 100 × 27.6³ + 10 × 27.6²)
- Using values: 27.6² = 761.76, 27.6³ = 21,024.576, 27.6⁴ = 580,278.2976
- Formula: 1 + (9 × 580,278.2976) / (580,278.2976 + 2,102,457.6 + 7,617.6)
- Formula: 1 + 5,222,504.6784 / 2,690,353.4976 = 1 + 1.9412 = 2.9412

Citizen Category Score: 2.9412
```

#### Example 2: Adding New Activity (Problem Solved)

**Before:** User had score of 2.537 with 3 activities
**After:** New "Forum Post" activity is added to Citizen category
**Result:** User's score remains 2.537 (unchanged!)

The user will only gain points when they actually complete the new activity.

### OLD SYSTEM Examples (Deprecated)

#### Example 1: New Activity

**Scenario:** User completes quest with "Tweet Quest" activity for the first time

```
Input:
- pointsAwarded: 5
- previousPoints: 0
- activityWeight: 0.8

Calculation:
- totalPoints = 0 + 5 = 5
- calculatedScore = 1 + (9 * 5⁴) / (5⁴ + 10000 * 5³ + 100 * 5²)
- calculatedScore = 1 + (9 * 625) / (625 + 1,250,000 + 2,500)
- calculatedScore = 1 + 5625 / 1,253,125
- calculatedScore = 1 + 0.00449 = 1.00449
- weightedScore = 1.00449 * 0.8 = 0.80359

Result:
- score: 1.00449
- weighted_score: 0.80359
```

#### Example 2: Repeated Activity

**Scenario:** Same user does the same activity again

```
Input:
- pointsAwarded: 3
- previousPoints: 5
- activityWeight: 0.8

Calculation:
- totalPoints = 5 + 3 = 8
- calculatedScore = 1 + (9 * 8⁴) / (8⁴ + 10000 * 8³ + 100 * 8²)
- calculatedScore = 1 + (9 * 4096) / (4096 + 5,120,000 + 6,400)
- calculatedScore = 1 + 36864 / 5,130,496
- calculatedScore = 1 + 0.00719 = 1.00719
- weightedScore = 1.00719 * 0.8 = 0.80575

Result:
- score: 1.00719
- weighted_score: 0.80575
```

#### Example 3: Category Score (OLD)

**Scenario:** User has 3 activities in Citizen category

```
Activities:
1. Tweet Quest: weighted_score = 0.80575
2. Discord Join: weighted_score = 1.20000
3. Profile Complete: weighted_score = 0.95000

Calculation:
- totalScore = 0.80575 + 1.20000 + 0.95000 = 2.95575
- activityCount = 3
- averageScore = 2.95575 / 3 = 0.98525

Citizen Category Score: 0.98525
```

## Cache System

### Cache Keys

```php
// All users
'local_reputation_scores_all_users' => [
    user_id => [category_id => score, ...]
]

// Individual user
"local_reputation_scores_user_{$userId}" => [
    1 => citizen_score,
    2 => mason_score,
    3 => sentinel_score
]
```

### Cache Lifecycle

1. **Creation**: When score is first requested
2. **Expiration**: 1h for all, 30min for individual
3. **Invalidation**: Automatic when `QuestActivityLog` is created
4. **Refresh**: On demand or auto when needed

### Auto-Invalidation

```php
// In QuestActivityLog model
protected static function boot()
{
    parent::boot();
    
    static::created(function ($log) {
        $scoreService = app(LocalReputationScoreService::class);
        $scoreService->invalidateUserCache($log->user_id);
    });
}
```

## Services and Components

### LocalReputationScoreService

Main service for local score calculation:

```php
// Get scores for user
$scores = $service->getUserScores($userId);
// Returns: [1 => 1.234, 2 => 2.567, 3 => 1.890]

// Calculate score for category
$score = $service->calculateCategoryScore($userId, $categoryId);

// All user scores
$allScores = $service->getAllUserScores();
```

### ReputationCalculator

Service for calculating and logging new scores:

```php
// Calculate quest completion
$result = $calculator->calculate($quest, $userId);

// Log individual points
$logData = $calculator->logActivityPoints(
    $userId, $activityId, $pointsAwarded, $questId, 'quest'
);
```

## Monitoring and Debugging

### Logs

```bash
# Track scoring process
tail -f storage/logs/laravel.log | grep "ReputationCalculator"

# Track cache invalidation
tail -f storage/logs/laravel.log | grep "Invalidated reputation"
```

### Data Analysis

```php
// Check logs for user
$logs = QuestActivityLog::where('user_id', $userId)
    ->orderBy('created_at', 'desc')
    ->get();

// Check for duplicates
$duplicates = QuestActivityLog::select('user_id', 'activity_id', 'quest_id')
    ->groupBy('user_id', 'activity_id', 'quest_id')
    ->havingRaw('COUNT(*) > 1')
    ->get();

// Check unsent logs
$unsent = QuestActivityLog::whereNull('sent_to_api_at')->count();
```

### Artisan Commands for Debugging

```bash
# Analyze logs
php artisan reputation:analyze --user=123

# Check discrepancies with API
php artisan reputation:reconcile --user=123

# Clear cache
php artisan reputation:clear-cache --user=123
```

## System Balancing

### Point Values

**Recommended point values for different activities:**

```php
// Basic activities
'profile_complete' => 10,
'twitter_follow' => 5,
'discord_join' => 8,

// Quest activities
'simple_quest' => 15,
'medium_quest' => 25,
'complex_quest' => 50,

// Special activities
'referral' => 20,
'verification' => 30,
```

### Activity Weights

**Recommended activity weights (0.0 - 1.0):**

```php
// High value
'main_quest_completion' => 1.0,
'verification_complete' => 0.9,

// Medium value
'social_engagement' => 0.7,
'profile_actions' => 0.6,

// Low value
'daily_actions' => 0.4,
'simple_clicks' => 0.3,
```

## Performance Optimizations

### Database Indexes

```sql
-- Key indexes for performance
CREATE INDEX idx_quest_activity_logs_user_activity ON quest_activity_logs(user_id, activity_id);
CREATE INDEX idx_quest_activity_logs_user_category ON quest_activity_logs(user_id, reputation_score_category_id);
CREATE INDEX idx_quest_activity_logs_created_at ON quest_activity_logs(created_at);
```

### Cache Strategies

1. **Eager Loading**: Load all necessary relations at once
2. **Batch Processing**: Process in groups of 100-500
3. **Background Jobs**: Heavy calculations in queue
4. **Selective Invalidation**: Invalidate only necessary cache

## Best Practices

### Development

1. **Formula Testing**: Test with different point values
2. **Cache Testing**: Check cache invalidation logic
3. **Performance Testing**: Test with large number of users
4. **Data Integrity**: Check for duplicates and inconsistencies

### Production

1. **Monitoring**: Track performance metrics
2. **Backup Strategy**: Regular backups of quest_activity_logs
3. **Reconciliation**: Regularly run reconciliation job
4. **Cleanup**: Periodically clean old unnecessary logs

### Troubleshooting

```bash
# Common problems and solutions

# Problem: Scores not updating
php artisan reputation:clear-cache
php artisan reputation:analyze --duplicates

# Problem: Discrepancies with API
php artisan reputation:reconcile --threshold=0.01

# Problem: Performance issues
php artisan reputation:analyze --unsent
php artisan queue:monitor
```

## Future Improvements

1. **Formula Tuning**: Adjust constants based on analytics
2. **Category Weights**: Add weights at category level
3. **Time Decay**: Reduce scores over time
4. **Achievement System**: Bonus points for milestones
5. **Machine Learning**: Predictive scoring based on behavior 