Create a table which will be called leaderboard.
Our current leaderboard has filters for the following variables:
1. category
- citizen (1)
- mason (2)
- sentinel (3)
- senator (4) (not yet active)

2. activity_type
- all (default)
- telegram_points

3. date_period
- alltime
- 2025-09 (september2025)
- 2025-10 (october2025)
- 2025-11 (november2025)

Each user can have MULTIPLE entries in the leaderboard table - one for each combination of category, activity_type, and date_period that they have points for.

Here are the table columns:

leaderboard
- id (primary key, auto-increment)
- user_id (foreign key to users table)
- category_id (1=citizen, 2=mason, 3=sentinel, 4=senator, NULL=all categories)
- activity_type (enum: 'all', 'telegram_points')
- date_period (varchar: 'alltime', '2025-09', '2025-10', '2025-11')
- points (decimal: total points for this user/category/activity/period combination)
- created_at (timestamp)
- updated_at (timestamp)

Total columns: 8 (much better than 27!)

Example entries:
- User 123, category_id=NULL, activity_type='all', date_period='alltime', points=1500
- User 123, category_id=1, activity_type='all', date_period='alltime', points=800
- User 123, category_id=1, activity_type='all', date_period='2025-09', points=200
- User 123, category_id=1, activity_type='telegram_points', date_period='alltime', points=300

NOTE:
- likely that the total_points field in quest_activity_logs is tied to an activity.
- i have rows where category_id total points is logged. not sure if this is what should be happening, if the above is true