# Command: Populate Points By Filter entries

## Command Overview

The command `PopulatePointsByFilterEntries` is used to populate the table `points_by_filter_entries` based on rows found in the `quest_activity_logs` table.

This command should be executed only **once** in production to populate the table `points_by_filter_entries`. If the method is executed more than once (that is, if `points_by_filter_entries` table is not empty), the CLI will ask whether we wish to drop and re-populate the table, or to cancel the operation.

## Motivation

The motivation behind the `points_by_filter_entries` table is to:
- optimize leaderboard filtering without having to re-calculate and re-sort rows from the `quest_activity_logs` on every request
- check if there are discrepancies between manually summed up `points`, and the `total_points`, which may indicate invalid duplicate entries in the `quest_activity_logs` table which should be removed (if duplicate activity completion is not valid).

In essence, this command processes all entries from `quest_activity_logs` by filtering activities based on all applicable combinations of leaderboard filters, sums up the "points" field for those filtered activities, and stores them in `points_by_filter_entries` as an individual row. Each applicable combination of filters for each user has its own row created.

// @todo section underneath is a work in progress
## total_points handling
The field "total_points" in the table `quest_activity_logs` represents all points the total points a user has gained for a specific activity_id.

An activity is always tied to one category.

So when we see "total_points", it is the number of points a user has gained totally for that particular activity (lets say a the activity is a citizen category).

If we want to see how much points a user's citizen category has, we should fetch all activities they have with that category, for each activity get the most recent completed one, and get all those most recently completed ones and sum up the "total_points" field.

If we want to get a users "total_points" across all categories, we would essentialy for each activity_id get the last questactivitylog entry of that activity, and sum up all "total_score" fields.

The problem lies in duplicate entries in `quest_activity_logs` - lets say we have the following table, with 1 duplicate entry.
| activity_id | category_id | points | total_points |
|-------------|-------------|--------|--------------|
|      2      |      1      |   50   |      50      |
|      2      |      1      |   50   |     100      |
|      2      |      1      |   50   |     150      |
|      2      |      1      |   50   |     150      | // duplicate

The duplicate is the last one. So when we get total_points as a reference, it is correct since the duplicate entry did not increment its value. 
However, if we manually calculate this users points using the points field in all these entries, 4x50 is 200, and this is a discrepancy from the real 150 value.

// @todo check
- is total_points is tied to user's activity_id only?
- is total_points is tied to a user's category_id only?
- is total_points is tied to a user's activity_id and category_id only?


### Applicable filters (as of 26 September 2025):
- reputation_score_category: All, 1, 2, 3
- activity: "All" or "Telegram Points"
- dateRange: "alltime", 2025-09, 2025-10, and 2025-11
- source: The source of the log (source column, e.g. 'manual', 'api', etc.)

Each filter can be combined with others, and "all" (NULL) is a valid value for each filter, representing no filtering on that dimension. For example, a row may represent points for a specific user, for a specific quest, in a specific month, or for all users in a given category, etc. The command generates all relevant combinations for efficient leaderboard queries.


