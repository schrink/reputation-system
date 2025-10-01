# Local Reputation Score System

## Overview

This system refactors how reputation scores are calculated. **Instead of reading from external API, scores are now calculated locally** based on data from the `QuestActivityLog` table.

> 📋 **Additional Documentation:**  
> - [Custom Artisan Commands](docs/ARTISAN_COMMANDS.md) - All custom commands in the project  
> - [Detailed Scoring System Explanation](docs/SCORING_SYSTEM_DETAILED.md) - In-depth analysis of formulas and processes

## What Changed

### Before (External API)
- User model called external MVP API (`/score/{wallet_address}`)
- Scores were cached for 1 hour
- System was prone to error due to external API dependency
- RefreshReputationScores job called API for all users

### Now (Local Calculation)
- Scores are calculated locally from `QuestActivityLog` table
- Uses the same formula as in `TotalCitizenScore.php`
- Cache is automatically invalidated when new activity is added
- Background job checks discrepancies with API

## How It Works

### Score Calculation

For each category (Citizen=1, Mason=2, Sentinel=3):

1. Get all activities for that category (`QuestActivity.reputation_score_category_id`)
2. For each activity, get the latest `QuestActivityLog` for the user and activity, and read cumulative `total_points` (or 0 if none)
3. Sum weighted points: `totalWeightedPoints += total_points * (activity->weight ?? 1)`
4. If `totalWeightedPoints == 0`, return `1.0`
5. Scale: `$scaledPoints = $totalWeightedPoints / 750`
6. Apply category formula and clamp to 10

```php
// Category score formula (as implemented in LocalReputationScoreService)
if ($totalWeightedPoints == 0) {
    return 1.0;
}

$scaledPoints = $totalWeightedPoints / 750; // production-aligned scaling

$calculatedScore = 1 + (9 * pow($scaledPoints, 4)) / (
    pow($scaledPoints, 4) +
    100 * pow($scaledPoints, 3) +
    10 * pow($scaledPoints, 2)
);

return min(round($calculatedScore, 8), 10.0);
```

### Caching

- **Per-user cache**: `local_reputation_scores_user_{user_id}` (30min)
- **All users cache**: `local_reputation_scores_all_users` (1h)
- Cache is automatically invalidated when `QuestActivityLog` is created/modified

## New Services and Commands

### LocalReputationScoreService

```php
$service = app(LocalReputationScoreService::class);

// Get scores for user
$scores = $service->getUserScores($userId); // [1 => 1.234, 2 => 2.567, 3 => 1.890]

// Force refresh
$scores = $service->getUserScores($userId, true);

// Get scores for all users
$allScores = $service->getAllUserScores();

// Clear cache
$service->clearCache();
$service->invalidateUserCache($userId);
```

### Artisan Commands

#### Analyze (check for issues)

```bash
# Analyze all logs
php artisan reputation:analyze

# Check specific user
php artisan reputation:analyze --user=123
php artisan reputation:analyze --afns=john-doe

# Only unsent logs or duplicates
php artisan reputation:analyze --unsent
php artisan reputation:analyze --duplicates

# Quick summary
php artisan reputation:analyze --summary
```

#### Reconciliation (check discrepancies)

```bash
# Check all users
php artisan reputation:reconcile

# Check specific user
php artisan reputation:reconcile --user=123
php artisan reputation:reconcile --afns=john-doe

# Run in background queue
php artisan reputation:reconcile --queue

# Change discrepancy threshold (default 0.1)
php artisan reputation:reconcile --threshold=0.05

# Detailed breakdown
php artisan reputation:reconcile --detailed
```

#### Sync (retry failed API calls)

```bash
# Retry logs older than 24h
php artisan reputation:sync

# Retry logs older than 48h  
php artisan reputation:sync --hours=48

# Dry run to see what would be synced
php artisan reputation:sync --dry-run

# Force sync even if newer logs exist
php artisan reputation:sync --force
```

#### Cache management

```bash
# Clear all cache
php artisan reputation:clear-cache

# Clear cache for specific user
php artisan reputation:clear-cache --user=123
```

### Background Job for Reconciliation

```php
// Check all users
ReconcileReputationScores::dispatch();

// Check specific user
ReconcileReputationScores::dispatch($userId, $threshold);

// Set on queue
ReconcileReputationScores::dispatch()->onQueue('reconciliation');
```

## Migration

### User Model Changes

These methods were refactored:
- `getAllReputationScores()` - now uses `LocalReputationScoreService`
- `getReputationScores($refresh)` - now calculates locally
- `fetchScoresForSingleUser()` - kept for reconciliation

### Automatic Cache Invalidation

`QuestActivityLog` model automatically invalidates cache when:
- New log is created
- `points`, `weighted_score` or `score` fields are changed

## Advantages of New System

1. **Reliability** - no dependency on external API
2. **Performance** - local calculation is faster
3. **Transparency** - clear where scores come from
4. **Monitoring** - reconciliation job checks discrepancies
5. **Cache invalidation** - automatically invalidates when needed

## Monitoring and Troubleshooting

### Logs

```bash
# Track score calculation
tail -f storage/logs/laravel.log | grep "reputation"

# Track discrepancies
tail -f storage/logs/laravel.log | grep "discrepancies"
```

### Discrepancy Files

```bash
# Discrepancies are saved in
ls storage/logs/reputation_discrepancies_*.json
```

### Status Check

```php
// Check if user has activity logs
$hasLogs = QuestActivityLog::where('user_id', $userId)->exists();

// Check cache status
$cacheKey = "local_reputation_scores_user_{$userId}";
$isCached = Cache::has($cacheKey);

// Compare with API
$localScores = app(LocalReputationScoreService::class)->getUserScores($userId);
$apiScores = User::fetchScoresForSingleUser($walletAddress);
```

## Queue Setup

For reconciliation background jobs, add queue:

```bash
# .env
QUEUE_CONNECTION=database

# Run worker
php artisan queue:work --queue=reconciliation
```

## Cron Setup

For regular discrepancy checking:

```bash
# crontab
# Every day at 2 AM
0 2 * * * cd /path/to/project && php artisan reputation:reconcile --queue
``` 