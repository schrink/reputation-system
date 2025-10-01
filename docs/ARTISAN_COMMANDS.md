# Custom Artisan Commands Documentation

This document contains all custom artisan commands in the project and explanations of how to use them.

> 📋 **Related Documentation:**  
> - [Local Reputation System](../LOCAL_REPUTATION_SYSTEM.md) - Overview of the new reputation system  
> - [Detailed Scoring System Explanation](SCORING_SYSTEM_DETAILED.md) - In-depth analysis of formulas and processes

## 📊 Reputation System Commands

### `reputation:analyze`

**Command:** `php artisan reputation:analyze`

**Description:** Analyzes QuestActivityLog table for potential issues like unsent logs, duplicates, and data integrity problems.

**Options:**
- `--user=ID` - Analyze logs for a specific user ID
- `--afns=NAME` - Analyze logs for a specific user by AFNS name  
- `--unsent` - Show only logs that were not sent to the API
- `--duplicates` - Show only duplicate log entries
- `--summary` - Show summary statistics only

**Examples:**
```bash
# Analyze all logs
php artisan reputation:analyze

# Analyze for specific user
php artisan reputation:analyze --user=123
php artisan reputation:analyze --afns=john-doe

# Only unsent logs
php artisan reputation:analyze --unsent

# Only duplicates
php artisan reputation:analyze --duplicates

# Quick summary
php artisan reputation:analyze --summary
```

### `reputation:reconcile`

**Command:** `php artisan reputation:reconcile`

**Description:** Compares local reputation scores with external MVP API and reports discrepancies.

**Options:**
- `--user=ID` - Check specific user by ID
- `--afns=NAME` - Check specific user by AFNS name  
- `--threshold=0.1` - Discrepancy threshold (default 0.1)
- `--queue` - Run in background queue
- `--detailed` - Show detailed per-category breakdown

**Examples:**
```bash
# Check all users
php artisan reputation:reconcile

# Check specific user
php artisan reputation:reconcile --user=123
php artisan reputation:reconcile --afns=john-doe

# Run in background
php artisan reputation:reconcile --queue

# Lower discrepancy threshold
php artisan reputation:reconcile --threshold=0.05

# Detailed breakdown
php artisan reputation:reconcile --detailed
```

### `reputation:sync`

**Command:** `php artisan reputation:sync`

**Description:** Retry sending failed QuestActivityLog entries to the MVP API.

**Options:**
- `--user=ID` - Sync logs for specific user ID only
- `--afns=NAME` - Sync logs for specific user by AFNS
- `--hours=24` - Only retry logs older than this many hours
- `--dry-run` - Show what would be synced without actually syncing
- `--force` - Force sync even if newer logs exist

**Examples:**
```bash
# Retry logs older than 24h
php artisan reputation:sync

# Retry logs older than 48h
php artisan reputation:sync --hours=48

# Dry run to see what would be synced
php artisan reputation:sync --dry-run

# Force sync for specific user
php artisan reputation:sync --user=123 --force
```

### `reputation:clear-cache`

**Command:** `php artisan reputation:clear-cache`

**Description:** Clear reputation score caches.

**Options:**
- `--user=ID` - Clear cache for specific user only

**Examples:**
```bash
# Clear all cache
php artisan reputation:clear-cache

# Clear cache for specific user
php artisan reputation:clear-cache --user=123
```

### `reputation:user-analysis`

**Command:** `php artisan reputation:user-analysis {user}`

**Description:** Comprehensive reputation score analysis for a specific user, showing all quests, step-by-step calculations, and detailed breakdown of how the final score is computed.

**Arguments:**
- `user` - User identifier (ID, email, or AFNS username)

**Options:**
- `--detailed` - Show detailed quest breakdown table with individual activities
- `--compare` - Compare local calculations with external API results
- `--export=FORMAT` - Export analysis to file (csv or json format)

**Examples:**
```bash
# Basic user analysis
php artisan reputation:user-analysis 123

# Analysis with detailed quest breakdown
php artisan reputation:user-analysis john@example.com --detailed

# Full analysis with API comparison
php artisan reputation:user-analysis john_afns --detailed --compare

# Export analysis to JSON file
php artisan reputation:user-analysis 123 --export=json

# Complete analysis with CSV export
php artisan reputation:user-analysis john@example.com --detailed --compare --export=csv
```

**Output Features:**
- **User Summary**: Basic information, total activities, membership date
- **Category Breakdown**: Points and activities grouped by quest categories (Citizen, Mason, Sentinel)
- **Score Calculations**: Step-by-step reputation score calculation with mathematical formula explanation
- **Detailed Quest List**: Chronological table of all user's quest activities (with `--detailed`)
- **API Comparison**: Side-by-side comparison of local vs external API scores (with `--compare`)
- **Export Capability**: Save complete analysis data to JSON or CSV files (with `--export`)

**Mathematical Formula Displayed:**
```
Score = 1 + (9 * P^4) / (P^4 + 10000*P^3 + 100*P^2)
Where P = Total Points in Category
```

## 🐦 Twitter/Social Media Commands

### `tweets:fetch`

**Command:** `php artisan tweets:fetch`

**Description:** Fetches tweet data from Twitter API, including media.

**Arguments:**
- `tweet_id` - Fetch specific tweet by ID

**Options:**
- `--reset-validity` - Reset all tweets to be valid

**Examples:**
```bash
# Fetch all pending tweets
php artisan tweets:fetch

# Fetch specific tweet
php artisan tweets:fetch 1234567890

# Reset validity of all tweets
php artisan tweets:fetch --reset-validity
```

### `app:auto-pending-tweets`

**Command:** `php artisan app:auto-pending-tweets`

**Description:** Processes pending tweets automatically for verification.

### `app:api-fetch-twitter`

**Command:** `php artisan app:api-fetch-twitter`

**Description:** Apify service for fetching Twitter data (currently empty implementation).

## 🔐 Security & Authentication Commands

### `sanctum:generate-token`

**Command:** `php artisan sanctum:generate-token`

**Description:** Generates a Sanctum API token for a user with specific abilities.

**Options:**
- `--user=ID` - User ID to generate token for (required)
- `--abilities=ability1,ability2` - Comma-separated list of abilities
- `--name=TOKEN_NAME` - Token name (optional)

**Examples:**
```bash
# Generate token for user
php artisan sanctum:generate-token --user=1 --abilities=manage-quests,view-users --name=api-token

# Token without specific abilities
php artisan sanctum:generate-token --user=1 --name=basic-token
```

## 🚰 Faucet & UTxO Commands

### `app:check-faucet-requests`

**Command:** `php artisan app:check-faucet-requests`

**Description:** Checks if there are more than 20 requests per day from the same IP and blocks the IP if necessary.

**Examples:**
```bash
# Check faucet requests
php artisan app:check-faucet-requests
```

### `utxos:check-and-prepare`

**Command:** `php artisan utxos:check-and-prepare`

**Description:** Checks if there are less than 50 prepared UTxOs of 100 ADA and creates more if needed (Cardano blockchain).

**Examples:**
```bash
# Check and prepare UTxOs
php artisan utxos:check-and-prepare
```

## 📊 Data Management Commands

### `app:sync-social-user-scores`

**Command:** `php artisan app:sync-social-user-scores`

**Description:** Synchronizes scores for social users.

### `app:manual-verifications`

**Command:** `php artisan app:manual-verifications`

**Description:** Processes manual verifications.

### `app:hal8-docs`

**Command:** `php artisan app:hal8-docs`

**Description:** Manages HAL8 documentation.

### `app:dump-quest-step-examples`

**Command:** `php artisan app:dump-quest-step-examples`

**Description:** Exports quest step examples.

### `resend:scores`

**Command:** `php artisan resend:scores`

**Description:** Resends scores to external system.

## 🎨 Utility Commands

### `generate:category-colors`

**Command:** `php artisan generate:category-colors`

**Description:** Generates colors for categories.

### `generate:docs-indexes`

**Command:** `php artisan generate:docs-indexes`

**Description:** Generates indexes for documentation.

### `remove:metadata-headers`

**Command:** `php artisan remove:metadata-headers`

**Description:** Removes metadata headers from files.

### `get:stake-pool-locations`

**Command:** `php artisan get:stake-pool-locations`

**Description:** Fetches stake pool locations.

### `app:filler`

**Command:** `php artisan app:filler`

**Description:** Utility command for filling data.

## 📋 Usage Patterns

### Regular Maintenance

```bash
# Daily - check discrepancies
php artisan reputation:reconcile --queue

# Weekly - analyze logs
php artisan reputation:analyze --summary

# Monthly - clear cache
php artisan reputation:clear-cache
```

### Troubleshooting

```bash
# When scores are incorrect - comprehensive user analysis
php artisan reputation:user-analysis 123 --detailed --compare
php artisan reputation:reconcile --user=123 --detailed
php artisan reputation:analyze --user=123 --duplicates

# When API sync is not working
php artisan reputation:sync --hours=48 --dry-run
php artisan reputation:analyze --unsent

# When data refresh is needed
php artisan reputation:clear-cache --user=123
php artisan tweets:fetch --reset-validity

# Deep-dive analysis for specific user issues
php artisan reputation:user-analysis john@example.com --detailed --export=json
```

### Development

```bash
# Create API token for testing
php artisan sanctum:generate-token --user=1 --abilities=manage-quests --name=dev-token

# Analyze logs during development
php artisan reputation:analyze --duplicates --summary
```

## ⚠️ Important Notes

1. **Queue Commands**: Commands with `--queue` option require queue worker to be running
2. **Docker Commands**: `utxos:check-and-prepare` works with Docker containers
3. **API Tokens**: Store generated API tokens securely, they are shown only once
4. **Rate Limiting**: Twitter API commands have rate limits
5. **Database Heavy**: Analysis commands can be slow for large databases

## 🔧 Monitoring

```bash
# Track logs
tail -f storage/logs/laravel.log | grep -E "(reputation|twitter|faucet)"

# Queue status
php artisan queue:monitor

# Failed jobs
php artisan queue:failed
```

## 🔄 Command Relationships

### Reputation Workflow

```bash
# 1. Analyze for issues
php artisan reputation:analyze --summary

# 2. Fix sync issues if found
php artisan reputation:sync --dry-run
php artisan reputation:sync

# 3. Check against API
php artisan reputation:reconcile

# 4. Clear cache if needed
php artisan reputation:clear-cache
```

### Daily Operations

```bash
# Morning checks
php artisan reputation:analyze --summary
php artisan app:check-faucet-requests

# Background maintenance
php artisan reputation:reconcile --queue
php artisan reputation:sync --queue
``` 