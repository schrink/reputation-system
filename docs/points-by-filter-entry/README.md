# PointsByFilterEntry Model Documentation

## Overview

The `PointsByFilterEntry` model is a critical component of the Apex Fusion reputation system that provides optimized leaderboard functionality. It serves as a pre-calculated cache table that stores user points aggregated by various filter combinations, eliminating the need to perform expensive real-time calculations on the main `quest_activity_logs` table.

## Purpose

The primary purpose of this model is to:
- **Optimize leaderboard queries** by pre-calculating points for common filter combinations
- **Reduce database load** by avoiding complex aggregations on the main activity logs table
- **Enable fast filtering** for leaderboards with multiple filter criteria (user, category, activity, date period)
- **Maintain data consistency** between the main logs and the optimized filter entries

## Database Schema

### Table: `points_by_filter_entries`

```sql
CREATE TABLE points_by_filter_entries (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    category_id BIGINT NULL,           -- 1=citizen, 2=mason, 3=sentinel, 4=senator, NULL=all categories
    activity_id BIGINT NULL,          -- NULL if all activities, id if tied to specific activity
    date_period VARCHAR(7) NULL,      -- '2025-09', '2025-10', etc. NULL for 'alltime'
    points INT NOT NULL,               -- Sum of points for this filter combination
    last_logged_total_points INT NULL, -- Cumulative points for alltime entries only
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    UNIQUE KEY unique_filter_combination (user_id, category_id, activity_id, date_period),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (category_id) REFERENCES reputation_score_categories(id),
    FOREIGN KEY (activity_id) REFERENCES quest_activities(id)
);
```

## Model Structure

### Fillable Fields
```php
protected $fillable = [
    'points',
    'last_logged_total_points',
    'user_id',
    'category_id',
    'activity_id', 
    'date_period',
];
```

### Relationships
```php
// User relationship
public function user()
{
    return $this->belongsTo(User::class);
}

// Category relationship  
public function category()
{
    return $this->belongsTo(ReputationScoreCategory::class);
}

// Activity relationship
public function activity()
{
    return $this->belongsTo(QuestActivity::class);
}
```

## Core Methods

### 1. `updateFromLogEntries(array $logEntries): void`

**Purpose**: Updates the filter entries table when a user completes a quest or activity.

**When Called**:
- When a user completes a quest step
- When a user completes an activity
- During real-time reputation updates
- Called by the QuestStateMachine after quest completion

**Parameters**:
- `$logEntries` - Array of new activity log entries to process

**What It Does**:
1. **Extracts user ID** from the first log entry
2. **Determines current date period** (current month in Y-m format)
3. **Incrementally updates from new log entries only** (no full historical recalculation)
4. **Gets active reputation categories** (Citizen, Mason, Sentinel)
5. **Processes filter combinations** for:
   - Current month + alltime periods
   - All categories + specific categories
   - All activities + specific activities (including Telegram Points)
6. **Calculates points from the provided new logs only** and increments existing entries
7. **Updates or creates entries** in the database

**Example Usage**:
```php
// Called automatically when user completes quest
$logEntries = [
    [
        'user_id' => 123,
        'activity_id' => 5,
        'points' => 25,
        'reputation_score_category_id' => 1,
        // ... other fields
    ]
];

PointsByFilterEntry::updateFromLogEntries($logEntries);
```

### 2. `calculatePointsFromNewLogs(array $logEntries, ?int $categoryId, ?int $activityId, string $period): int`

**Purpose**: Calculates points for a specific filter combination from the newly created logs only.

**Parameters**:
- `$logEntries` - Array of new activity log payloads
- `$categoryId` - Category ID (null for all categories)
- `$activityId` - Activity ID (null for all activities)  
- `$period` - Time period ('alltime' or 'YYYY-MM')

**What It Does**:
1. **Filters new logs** based on category, activity, and time period
2. **Sums the points** field from matching new logs
3. **Returns total points** as integer

### 3. `getUpdatedTotalPoints(int $userId, ?int $categoryId, ?int $activityId): int`

**Purpose**: Returns the up-to-date cumulative total (all-time) from `quest_activity_logs`.

**Parameters**:
- `$userId` - User ID
- `$categoryId` - Category ID (null for all categories)
- `$activityId` - Activity ID (null for all activities)

**What It Does**:
1. **Specific activity**: Gets the latest `total_points` for that activity
2. **All activities + specific category**: Sums the latest `total_points` for each activity in that category
3. **All activities + all categories**: Sums the latest `total_points` across all activities and categories

**Important Notes**:
- Only used for 'alltime' entries (period null)
- Correctly handles quests with multiple activities across different categories

## When Methods Are Called

### 1. Quest Completion Flow

```mermaid
graph TD
    A[User Completes Quest] --> B[QuestStateMachine]
    B --> C[ReputationCalculator]
    C --> D[QuestActivityLog Created]
    D --> E[PointsByFilterEntry::updateFromLogEntries]
    E --> F[Filter Entries Updated]
```

### 2. Real-time Updates

The `updateFromLogEntries` method is called:
- **After quest completion** - When QuestStateMachine processes a completed quest
- **During reputation updates** - When ReputationCalculator logs new points
- **Via event listeners** - When QuestActivityLog model fires created events
- **Manual updates** - When admin manually awards points

### 3. Initial Population

The table is initially populated using:
```bash
php artisan points:populate-filter-entries
```

This command processes all historical data and creates initial filter entries.

## Filter Combinations

The model creates entries for all possible combinations of:

### Categories
- **NULL** - All categories combined
- **1** - Citizen category only
- **2** - Mason category only  
- **3** - Sentinel category only

### Activities
- **NULL** - All activities combined
- **Specific ID** - Individual activity (e.g., Telegram Points)

### Date Periods
- **NULL** - Alltime (stored as NULL in database)
- **'2025-09'** - September 2025
- **'2025-10'** - October 2025
- **'2025-11'** - November 2025
- **Future months** - Dynamically detected from activity logs

## Data Flow Example

### Example: User Completes Quest

1. **User completes quest** with "Tweet Activity" (ID: 5, Category: Citizen)
2. **QuestStateMachine** processes completion
3. **ReputationCalculator** calculates points (25 points awarded)
4. **QuestActivityLog** entry created
5. **PointsByFilterEntry::updateFromLogEntries** called with log data
6. **Filter entries updated** for:
   - User 123, Category 1, Activity 5, Current Month
   - User 123, Category 1, Activity 5, Alltime
   - User 123, Category NULL, Activity 5, Current Month
   - User 123, Category NULL, Activity 5, Alltime
   - User 123, Category 1, Activity NULL, Current Month
   - User 123, Category 1, Activity NULL, Alltime
   - User 123, Category NULL, Activity NULL, Current Month
   - User 123, Category NULL, Activity NULL, Alltime

## Performance Benefits

### Before (Without Filter Entries)
```sql
-- Expensive query for leaderboard
SELECT user_id, SUM(points) as total_points
FROM quest_activity_logs 
WHERE reputation_score_category_id = 1 
  AND created_at >= '2025-09-01' 
  AND created_at < '2025-10-01'
GROUP BY user_id
ORDER BY total_points DESC;
```

### After (With Filter Entries)
```sql
-- Fast query for leaderboard
SELECT user_id, points as total_points
FROM points_by_filter_entries 
WHERE category_id = 1 
  AND date_period = '2025-09'
ORDER BY points DESC;
```

## Maintenance and Monitoring

### Cache Invalidation
The filter entries are automatically updated when:
- New activity logs are created
- Quest completions occur
- Manual point adjustments are made

### Data Consistency
Regular reconciliation should be performed:
```bash
# Check for discrepancies
php artisan points:populate-filter-entries --dry-run

# Reconcile specific user
php artisan points:populate-filter-entries --user=123
```

### Monitoring Queries
```sql
-- Check entry counts
SELECT COUNT(*) FROM points_by_filter_entries;

-- Check for missing entries
SELECT user_id, COUNT(*) as entry_count 
FROM points_by_filter_entries 
GROUP BY user_id 
HAVING entry_count < expected_count;

-- Verify data consistency
SELECT p.user_id, p.points as filter_points, 
       SUM(q.points) as log_points
FROM points_by_filter_entries p
LEFT JOIN quest_activity_logs q ON p.user_id = q.user_id
WHERE p.category_id = 1 AND p.date_period = '2025-09'
GROUP BY p.user_id, p.points;
```

## Integration Points

### With QuestStateMachine
```php
// In QuestStateMachine after quest completion
$logEntries = $this->reputationCalculator->calculate($quest, $userId);
PointsByFilterEntry::updateFromLogEntries($logEntries);
```

### With ReputationCalculator
```php
// After logging activity points
$logData = $calculator->logActivityPoints($userId, $activityId, $points, $questId, 'quest');
PointsByFilterEntry::updateFromLogEntries([$logData]);
```

### With Leaderboard Queries
```php
// Fast leaderboard query
$leaderboard = PointsByFilterEntry::where('category_id', 1)
    ->where('date_period', '2025-09')
    ->orderBy('points', 'desc')
    ->with('user')
    ->get();
```

## Best Practices

### Development
1. **Always call updateFromLogEntries** after creating activity logs
2. **Test with dry-run** before production updates
3. **Monitor data consistency** regularly
4. **Use proper indexing** on filter columns

### Production
1. **Regular reconciliation** with main logs
2. **Monitor performance** of leaderboard queries
3. **Backup strategy** for filter entries
4. **Cache invalidation** when needed

### Troubleshooting
```bash
# Common issues and solutions

# Problem: Missing filter entries
php artisan points:populate-filter-entries --user=123

# Problem: Inconsistent data
php artisan points:populate-filter-entries --dry-run

# Problem: Performance issues
# Check database indexes on filter columns
```

## Future Enhancements

1. **Automatic reconciliation** - Background job to check consistency
2. **Performance monitoring** - Track query performance improvements
3. **Data validation** - Automated checks for data integrity
4. **Cache optimization** - Further optimization of filter combinations
5. **Analytics integration** - Track usage patterns and optimize accordingly
