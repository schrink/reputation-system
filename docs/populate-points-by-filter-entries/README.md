# Command: Populate Points By Filter entries

## Command Overview

The command `PopulatePointsByFilterEntries` is used to populate the table `points_by_filter_entries` based on rows found in the `quest_activity_logs` table.

This command should be executed only **once** in production.

> **⚠️ WARNING:**  
> This command is **potentially destructive** and should only be run with caution.
>
> Running `PopulatePointsByFilterEntries` will overwrite the contents of the `points_by_filter_entries` table, intended to be used for the leaderboard functionality.
>
> If the table already contains data, you will be prompted to either drop and re-populate the table or cancel the operation.
>
> **Do not run this command in production unless you are certain you want to rebuild the table.**
>
> **Do not run this command in production if you are unsure of the validity of data in the `quest_activity_logs` table.**


In essence, this command processes all entries from `quest_activity_logs` by filtering activities based on all applicable combinations of leaderboard filters, sums up the "points" field for those filtered activities, and stores them in `points_by_filter_entries` as an individual row. Each applicable combination of filters for each user has its own row created.

## Command Details

### Command Signature
```bash
php artisan reputation:populate-filter-entries [options]
```

### Available Options
- `--user=ID` - Process only a specific user (optional)
  - **Important**: When `--user` is specified, only that user's entries are affected
  - Existing entries for other users remain untouched
  - Only deletes and recreates entries for the specified user
- `--dry-run` - Preview what would be created without making changes
- `--chunk-size=N` - Process users in chunks of N (default: 100)

### What the Command Does

1. **Data Source**: Reads all entries from `quest_activity_logs` table
2. **Filter Combinations**: Creates entries for all applicable filter combinations:
   - **User**: Each unique user in the system
   - **Category**: All categories (1=Citizen, 2=Mason, 3=Sentinel) + NULL (all categories)
   - **Activity**: All activities + NULL (all activities) + specific "Telegram Points" activity
   - **Date Period**: "alltime" (NULL) + all months from 2025-09 onwards (dynamically detected from activity logs)
3. **Point Calculation**: For each combination, sums the `points` field from filtered logs
4. **Total Points Tracking**: For "alltime" entries, sets `last_logged_total_points` by summing the latest `total_points` per activity (per category when filtered), correctly handling "all categories" and "all activities" combinations
5. **Storage**: Creates/updates entries in `points_by_filter_entries` table

### Date Period Processing
The command processes date periods dynamically based on activity logs:
- **Alltime** (stored as NULL) - Always included
- **Dynamic months** - All months from 2025-09 onwards that appear in activity logs
- **Minimum date**: 2025-09 (September 2025) - Only periods from this date onwards are processed
- **Future-proof**: New months are automatically included as they appear in activity logs

### Safety Features
- **Confirmation Prompt**: If table contains data, asks before overwriting
- **Dry Run Mode**: Preview changes without applying them
- **Chunked Processing**: Handles large datasets efficiently
- **Progress Tracking**: Shows progress bar during execution

### Example Usage
```bash
# Dry run to preview changes
php artisan reputation:populate-filter-entries --dry-run

# Process specific user
php artisan reputation:populate-filter-entries --user=123

# Process with custom chunk size
php artisan reputation:populate-filter-entries --chunk-size=50
```

## Motivation
The motivation behind the `points_by_filter_entries` table is to:
- Optimize leaderboard queries without having to re-filter rows and re-calculate points from the `quest_activity_logs` table on each request
- Check if there are discrepancies between the `points` and the `total_points` fields in `quest_activity_logs`. Differences between the two would indicate invalid duplicate entries in the `quest_activity_logs` table. More regarding the discrepancy issue is in the underneath.


## Discrepancy between `points` and `total points`
Each row in the table `quest_activity_logs` has many fields, two of which are `points` and `total_points`.

- `points` represents points a user gained for completing a specific activity.
- `total_points` tracks a user's cummulative points **per activity**.

>Note: An activity is always tied to one category. Example: activity 1 (such as _Social Media_) grants points to category 1 (_Citizen_).

With this in mind, it is possible to calculate all time cummulative points for any user, with filtering for `activity_id`, `category_id`.

1. to fetch a user's **cummilative points for one activity**, we can fetch the most recent `user_id` + `activity_id` combination, and the total score will be in the `total_score` field

2. To calculate a user's **cummulative points for one category**, we would fetch all `user_id`+`category_id` combinations, sort by `activity_id`. Then, for each sorted activity array, fetch the most recent entry's `total_points` amount. Then, sum all of the `total_points` amounts.

3. If we wish to fetch a user's **cummulative points for all categories combined**, we could fetch all rows for a `user_id`, sort by `activity_id`, and then (like in point 2.) for each sorted activity array, fetch the most recent entry's `total_points` amount. Then, sum all of the `total_points` amounts.

### The issue
The issues lies in the need to filter by time phrame. 
- we will need to show points gained in **September 2025**.
- we will also add a filter for the **Citizen** category.
- and a filter for the **"Telegram Points"** activity.

In such cases, we cannot rely on the `total_points` field as it is cummilative, all time.

In order to calculate points where a time filter is present, we would have to filter out rows from `quest_activity_logs` by date the row was created (aka activity was complete), and then sum the `points` field for all remaining rows.

The problem lies in duplicate entries in `quest_activity_logs` - lets say we have the following `quest_activity_logs` table, with 1 duplicate entry (as the last row). We wish to filter for points gained in September 2025, and these are those rows for some user:

| activity_id | category_id | points | total_points      |
|-------------|-------------|--------|-------------------|
|      2      |      1      |   50   |    1050          |
|      2      |      1      |   50   |    1100          |
|      2      |      1      |   50   |    1150          |
|      2      |      1      |   50(‼️)   |    1150 (⚠️)      | 

Notice how `total_points` is much greater than `points`, since the user has been accumulating points before sepmeber (they had 1000 points before earning the first 50 shown here in the table).

When we use `total_points` to get a users total all time cummulative points, it is correct since the duplicate entry did not increment its value.

However, we cannot use `total_points` if we want to get the points this user earned in September 2025. 

(‼️) However, due to the duplicate entry, if we sum all the `points` entries for september, we have an additional 50 points. This causes the discrepency which makes summing the `points` field unreliable for time phrase based filtering.

Essentially, whenever summing multiple `points` field is used to calculate a users points, it may not be reliable. This is likely due to duplicate entries.

### Potential solution
>Unconfirmed, this is just brainstorming based on the written above. Do not act on any of what is written underneath before confirming posible side-effects to the system.

- One idea would be to remove duplicate fields - potentially, find entries where `user_id`+`quest_id`+`activity_id`+`category_id`+`points`+`total_points` are the same. If these rows all have the same `total_points`, it means that point incrementation did not happen and that we have a duplicate. From here, we could simply keep the most recent one of those entries, and drop the others. In theory, it would have no effect on the `total_points` field, but it would allow us to use the `poins` field reliably.
    - In the event that the error was with the incrementation of the `total_points` field (if the activity was valid, but for some reason the value of points did not increment), the above solution is not a valid solution.

- We could potentially check if there is a duplicate which is not allowed, for example an activity is part of a quest which can only be completed once. If we find such entries, we should be able to remove them. If the `total_points` in this case was not incremented, this can give us more confidence that this is in fact an invalid duplicate.

--- 
@todo - underneath is still in progress
### Applicable filters for the Leaderboard (as of 26 September 2025):
- reputation_score_category: All, 1, 2, 3
- activity: "All" or "Telegram Points"
- dateRange: "alltime" + all months from 2025-09 onwards (dynamically detected)
- source: The source of the log (source column, e.g. 'manual', 'api', etc.)

Each filter can be combined with others, and "all" (NULL) is a valid value for each filter, representing no filtering on that dimension. For example, a row may represent points for a specific user, for a specific quest, in a specific month, or for all users in a given category, etc. The command generates all relevant combinations for efficient leaderboard queries.


