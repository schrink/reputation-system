<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\QuestActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class LeaderboardController extends Controller
{
    private const CACHE_KEY_LEADERBOARD = 'leaderboard_data';
    private const CACHE_TTL_LEADERBOARD = 300; // 5 minutes

    public function index()
    {
        $startTime = microtime(true);
        $currentUserId = Auth::id();

        $usersQuery = User::whereNotNull('afns')
            ->whereNotNull('profile->preferredRole')
            ->whereNotNull('profile->profile_address')
            ->orderBy('total_score', 'desc')
            ->select('id', 'name', 'email', 'wallet_address', 'afns', 'profile', 'total_score');

        // Fetch the entire sorted and ranked user list and map to the expected format
        $users = $usersQuery->limit(1000)->get()->map(function ($user, $index) {
            return [
                'id' => $user->id,
                'rank' => $index + 1,
                'afns' => $user->afns, // Accessor handles the name logic
                'preferredRole' => $user->profile['preferredRole'] ?? null,
                'totalScore' => (float)$user->total_score,
            ];
        });

        // Fetch current user's specific rank if they exist
        $currentUserRank = null;
        if ($currentUserId) {
             $currentUserData = DB::table('users')
                ->select('total_score')
                ->where('id', $currentUserId)
                ->first();

            if($currentUserData) {
                $currentUserRank = DB::table('users')
                    ->where('total_score', '>', $currentUserData->total_score)
                    ->count() + 1;
            }
        }
        
        $totalUsers = $users->count();

        // Find the current user's index in the fetched list
        $currentUserIndex = $users->search(fn($user) => $user['id'] === $currentUserId);
        
        // Initialize variables for slicing the leaderboard
        $topUsers = collect();
        $middleUsers = collect();
        $lastUsers = collect();
        $hasMoreBeforeMiddle = false;
        $hasMoreAfterMiddle = false;

        // Logic to determine which sections of the leaderboard to show
        if ($currentUserIndex !== false && $currentUserIndex < 10) {
            // 1) User is in the top 10: Show top 15, bottom 5
            $topUsers = $users->take(15);
            $hasMoreAfterMiddle = $totalUsers > 15;
            if ($totalUsers > 15) { // Only show last users if they don't overlap with top 15
                $lastUsers = $users->slice(-5);
            }
        } elseif ($currentUserIndex !== false && $currentUserIndex >= 10 && $currentUserIndex < 15) {
            // 2) User is Rank 11-15: Show top 10, middle 5 (ranks 11-15), bottom 5
            $topUsers = $users->take(10);
            $middleUsers = $users->slice(10, 5);
            $hasMoreBeforeMiddle = true; // Always true since top 10 exists
            $hasMoreAfterMiddle = $totalUsers > 15;
            if ($totalUsers > 15) { // Only show last users if they don't overlap with middle section
                $lastUsers = $users->slice(-5);
            }
        } elseif ($currentUserIndex !== false && $currentUserIndex >= 15 && $currentUserIndex < $totalUsers - 5) {
            // 3) User is in the middle (Rank 16 to Total-6): Show top 10, 5 users around current, bottom 5
            $topUsers = $users->take(10);
            $middleUsers = $users->slice(max(10, $currentUserIndex - 2), 5); // Ensure middle starts after top 10
            $hasMoreBeforeMiddle = true; // Always true since top 10 exists
            $hasMoreAfterMiddle = true; // Always true since bottom 5 exists and is separate
            $lastUsers = $users->slice(-5);
        } elseif ($currentUserIndex !== false) { // User is in the last 5 or $totalUsers <= 15 etc.
            // 4) User is in the bottom 5: Show top 10, bottom 5
            $topUsers = $users->take(10);
            $hasMoreBeforeMiddle = $totalUsers > 10; // True if there are users between top 10 and bottom 5
            $lastUsers = $users->slice(-5);
        } else {
            // Fallback if user not found or not ranked (e.g., doesn't meet criteria)
            $topUsers = $users->take(15);
            $hasMoreAfterMiddle = $totalUsers > 15;
            if ($totalUsers > 15) {
                 $lastUsers = $users->slice(-5);
            }
        }

        $endTime = microtime(true);
        $executionTime = round($endTime - $startTime, 2);

        if($executionTime >= 1.0){ // Lowered threshold for logging warning
            Log::warning('Slow Leaderboard load time', [
                'route' => '/hall-of-fame',
                'method' => 'LeaderboardController@index',
                'execution_time_seconds' => $executionTime
            ]);
        }

        return Inertia::render('RepScore/Leaderboard', [
            'title' => 'Hall of Fame',
            'topUsers' => $topUsers->values(),
            'middleUsers' => $middleUsers->values(),
            'lastUsers' => $lastUsers->values(),
            'hasMoreBeforeMiddle' => $hasMoreBeforeMiddle,
            'hasMoreAfterMiddle' => $hasMoreAfterMiddle,
        ]);
    }
    

    // @note not implemented or used at this time
    public function indexUpdated()
    {
        $startTime = microtime(true);
        $currentUserId = Auth::id();

        /* Getting 'category' filter if set */
        $categoryQueryParam = trim((string) request()->query('category', ''));
        
        $categoryOptions = [
            'citizen' => 1,
            'mason' => 2,
            'sentinel' => 3,
            // 'senator' => 4, // @todo comment this out when senator role is active
        ];
        $category = array_key_exists($categoryQueryParam, $categoryOptions) ? $categoryOptions[$categoryQueryParam] : null;
        
        /* Getting 'view' filter if set - showing either for all activities, or just for TG Mini App points */
        // @todo NOT IMPLEMENTED YET - apply this parameter in the query underneath
        $activityQueryParam = trim((string) request()->query('view', ''));
        

        $activityFilterOptions = [
            'telegram_points' => 'telegram_points' // @note update this value to the valid activity name for TG mini app point transfer to rep system
        ];

        $activityFilter = array_key_exists($activityQueryParam, $activityFilterOptions) ? $activityFilterOptions[$activityQueryParam] : null;


        /* Getting date range based on queryParameter */
        $dateRangeQueryParam = trim(strtolower((string) request()->query('month', '')));
        
        $dateRangeOptions = [
            'september' => [
                'start' => now()->setYear(2025)->setMonth(9)->setDay(1)->startOfDay()->toISOString(),
                'end' => now()->setYear(2025)->setMonth(9)->endOfMonth()->endOfDay()->toISOString()
            ],
            'october' => [
                'start' => now()->setYear(2025)->setMonth(10)->setDay(1)->startOfDay()->toISOString(),
                'end' => now()->setYear(2025)->setMonth(10)->endOfMonth()->endOfDay()->toISOString()
            ],
            'november' => [
                'start' => now()->setYear(2025)->setMonth(11)->setDay(1)->startOfDay()->toISOString(),
                'end' => now()->setYear(2025)->setMonth(11)->endOfMonth()->endOfDay()->toISOString()
            ],
            'december' => [
                'start' => now()->setYear(2025)->setMonth(12)->setDay(1)->startOfDay()->toISOString(),
                'end' => now()->setYear(2025)->setMonth(12)->endOfMonth()->endOfDay()->toISOString()
            ],
        ];

        $dateRange = array_key_exists($dateRangeQueryParam, $dateRangeOptions) ? $dateRangeOptions[$dateRangeQueryParam] : null;


        /* 1. Get users - un-ordered */
        $userQuery = User::whereNotNull('afns')
            ->whereNotNull('profile->preferredRole')
            ->whereNotNull('profile->profile_address')
            ->select('id', 'name', 'email', 'wallet_address', 'afns', 'profile', 'total_score');

        // 2. Query param handling

        /** 
         * The following switch statement handles different combinations of query parameters (category, dateRange, activityFilter)
         * to determine how to filter, join, and sort users for the leaderboard. Each case corresponds to a specific filter scenario:
         * - Only category is set: show users ranked by their score in that category.
         * - Category and dateRange are set: show users ranked by their points in that category within the specified date range.
         * - Only dateRange is set: show users ranked by their points within the specified date range, regardless of category.
         *  @todo additional cases can be added for other combinations, such as including activityFilter. */
        switch (true) {                    
            // 2.1 Filters: CATEGORY
            // Display all-time ranking of users based on score they have in an applied category (rank all users based on their citizen score)
            case (is_null($category) === false && is_null($activityFilter) && is_null($dateRange)):
                $users = $userQuery->get()->map(function ($user) use ($category) {
                    $user['categoryScore'] = $user->getReputationScores()[$category];
                    return $user;
                })->sortByDesc('categoryScore')->values()->map(function ($user, $index) use ($category) {
                    return [
                        'rank' => $index + 1,
                        'id' => $user->id,
                        'afns' => $user->afns, // Accessor handles the name logic
                        'preferredRole' => $category,
                        'totalScore' => (float)$user->total_score,
                        'categoryScore'=>(float)$user->categoryScore
                    ];
                });

                break;
                
            // 2.2 Filters: DATE_RANGE
            // Display all-time ranking of users based on points which where achieved within the defined DATE_RANGE
            case (is_null($category) && is_null($activityFilter) && is_null($dateRange) === false):
                // questActivityLogs are included for further processing
                $users = $userQuery->with(['questActivityLogs' => function ($query) use ($category) {
                    //@todo filter out points earned outside of the dateRange filter
                    return $query;
                }])->get()->map(function ($user) {
                    // @todo aggregating points for this category for this period, and sorting by number is necessary
                    $user['total_points'] = $user->questActivityLogs->sum('total_points');
                    return [
                        'id' => $user->id,
                        'afns' => $user->afns, // Accessor handles the name logic
                        'preferredRole' => $user->profile['preferredRole'] ?? null,
                        'totalScore' => (float)$user->total_score,
                        'total_points' => $user->questActivityLogs->sum('total_points')
                    ];
                })->sortByDesc('total_points')->values()->map(function ($user, $index) {
                    $user['rank'] = $index + 1; // @todo rank is determined later with total_points
                    return $user;
                });
                break;

            // 2.2 Filters: CATEGORY and DATE_RANGE - @audit-issue - STILL NOT FULLY READY, adjust to be like for when DATE_RANGE is applied
            case (is_null($category) === false && is_null($activityFilter) && is_null($dateRange) === false):
                // If the 'dateRange' filter is applied (not null), a user's rank for that period can only be calculated by points.
                // These points are collected from the 'QuestActivityLogs', so we join it to each user for further processing

                $users = $userQuery->with(['questActivityLogs' => function ($query) use ($category) {
                    //@todo filter out points earned outside of the dateRange filter
                    return $query->where('reputation_score_category_id', $category);
                }])
                ->get()->map(function ($user) {
                    // @todo aggregating points for this category for this period, and sorting by number is necessary
                    $user['total_points'] = $user->questActivityLogs->sum('total_points');
                    return [
                        'id' => $user->id,
                        'afns' => $user->afns, // Accessor handles the name logic
                        'preferredRole' => $user->profile['preferredRole'] ?? null,
                        'totalScore' => (float)$user->total_score,
                        'total_points' => $user->questActivityLogs->sum('total_points')
                    ];
                })->sortByDesc('total_points')->values()->map(function ($user, $index) {
                    $user['rank'] = $index + 1; // @todo rank is determined later with total_points
                    return $user;
                });
                break;


            // default case: NO FILTERS APPLIED - do nothing, keep $userQuery as it was. Fallback to default leaderboard with no filtering
            default:
                $users = $userQuery->orderByDesc('total_score')->get()->map(function ($user, $index) {
                    return [
                        'rank' => $index + 1,
                        'id' => $user->id,
                        'afns' => $user->afns, // Accessor handles the name logic
                        'preferredRole' => $user->profile['preferredRole'] ?? null,
                        'totalScore' => (float)$user->total_score,
                    ];
                });
                break;   
        }

        return $users; //@note debug line


        // return $this->constructLeaderboardByActivityLogs($category, $dateRange); //@todo continue work on this

        // Fetch current user's specific rank if they exist
        $currentUserRank = null;
        if ($currentUserId) {
             $currentUserData = DB::table('users')
                ->select('total_score')
                ->where('id', $currentUserId)
                ->first();

            if($currentUserData) {
                $currentUserRank = DB::table('users')
                    ->where('total_score', '>', $currentUserData->total_score)
                    ->count() + 1;
            }
        }
        
        $totalUsers = $users->count();

        // Find the current user's index in the fetched list
        $currentUserIndex = $users->search(fn($user) => $user['id'] === $currentUserId);
        
        // Initialize variables for slicing the leaderboard
        $topUsers = collect();
        $middleUsers = collect();
        $lastUsers = collect();
        $hasMoreBeforeMiddle = false;
        $hasMoreAfterMiddle = false;

        // Logic to determine which sections of the leaderboard to show
        if ($currentUserIndex !== false && $currentUserIndex < 10) {
            // 1) User is in the top 10: Show top 15, bottom 5
            $topUsers = $users->take(15);
            $hasMoreAfterMiddle = $totalUsers > 15;
            if ($totalUsers > 15) { // Only show last users if they don't overlap with top 15
                $lastUsers = $users->slice(-5);
            }
        } elseif ($currentUserIndex !== false && $currentUserIndex >= 10 && $currentUserIndex < 15) {
            // 2) User is Rank 11-15: Show top 10, middle 5 (ranks 11-15), bottom 5
            $topUsers = $users->take(10);
            $middleUsers = $users->slice(10, 5);
            $hasMoreBeforeMiddle = true; // Always true since top 10 exists
            $hasMoreAfterMiddle = $totalUsers > 15;
            if ($totalUsers > 15) { // Only show last users if they don't overlap with middle section
                $lastUsers = $users->slice(-5);
            }
        } elseif ($currentUserIndex !== false && $currentUserIndex >= 15 && $currentUserIndex < $totalUsers - 5) {
            // 3) User is in the middle (Rank 16 to Total-6): Show top 10, 5 users around current, bottom 5
            $topUsers = $users->take(10);
            $middleUsers = $users->slice(max(10, $currentUserIndex - 2), 5); // Ensure middle starts after top 10
            $hasMoreBeforeMiddle = true; // Always true since top 10 exists
            $hasMoreAfterMiddle = true; // Always true since bottom 5 exists and is separate
            $lastUsers = $users->slice(-5);
        } elseif ($currentUserIndex !== false) { // User is in the last 5 or $totalUsers <= 15 etc.
            // 4) User is in the bottom 5: Show top 10, bottom 5
            $topUsers = $users->take(10);
            $hasMoreBeforeMiddle = $totalUsers > 10; // True if there are users between top 10 and bottom 5
            $lastUsers = $users->slice(-5);
        } else {
            // Fallback if user not found or not ranked (e.g., doesn't meet criteria)
            $topUsers = $users->take(15);
            $hasMoreAfterMiddle = $totalUsers > 15;
            if ($totalUsers > 15) {
                 $lastUsers = $users->slice(-5);
            }
        }

        $endTime = microtime(true);
        $executionTime = round($endTime - $startTime, 2);

        if($executionTime >= 1.0){ // Lowered threshold for logging warning
            Log::warning('Slow Leaderboard load time', [
                'route' => '/hall-of-fame',
                'method' => 'LeaderboardController@index',
                'execution_time_seconds' => $executionTime
            ]);
        }

        return Inertia::render('RepScore/LeaderboardNew', [
            'title' => 'Hall of Fame',
            'topUsers' => $topUsers->values(),
            'middleUsers' => $middleUsers->values(),
            'lastUsers' => $lastUsers->values(),
            'hasMoreBeforeMiddle' => $hasMoreBeforeMiddle,
            'hasMoreAfterMiddle' => $hasMoreAfterMiddle,
        ]);
    }


    /* protected function constructLeaderboardByActivityLogs($categoryIdFilter = null, $dateRange = null)
    {
        // Query to get quest activity logs for a specific user. Joining quest_activities and reputation_score_categories as well.
        $ungroupedData = QuestActivityLog::when($dateRange !== null, function($query) use ($dateRange) {
                    $query->whereBetween('quest_activity_logs.updated_at', $dateRange);
                }
            )
            ->when(!is_null($categoryIdFilter), function($query) use ($categoryIdFilter) {
                $query->where('quest_activities.reputation_score_category_id', $categoryIdFilter);
            })
            ->join('quest_activities', 'quest_activities.id', '=', 'quest_activity_logs.activity_id')
            ->select(
                'quest_activity_logs.total_points', // weighted points from activity
                'quest_activity_logs.user_id', // user id who completed activity
                'quest_activity_logs.reputation_score_category_id', // category_id receiving points
                'quest_activity_logs.updated_at', // date completed
            )
            ->get();

        // Group the data by user_id and return the grouped collection with summed total score, sorted in descending order
        $sortedLeaderboard = array_values(
            $ungroupedData
                ->groupBy('user_id')
                ->values()->map(function ($items) {
                    return [
                        'user_id'=> $items->first()->user_id,
                        'points'=> $items->sum('total_points')
                    ];
                })
                ->sortByDesc('points')
                ->toArray()
        );

        // Get all user_ids from the sorted leaderboard
        $userIds = collect($sortedLeaderboard)->pluck('user_id')->all();

        // Fetch user data for these user_ids
        $users = User::whereIn('id', $userIds)
            ->select('id', 'name', 'email', 'wallet_address', 'afns', 'profile', 'total_score')
            ->get()
            ->keyBy('id');

        // Merge user data into the leaderboard
        $sortedLeaderboard = collect($sortedLeaderboard)->map(function ($item) use ($users) {
            $user = $users->get($item['user_id']);
            return array_merge($item, [
                'afns' => $user->afns ?? null,
                'category_rep_scores' => $user->getReputationScores(),
                'avg_rep_score' => $user->total_score,
            ]);
        })->toArray();

        return $sortedLeaderboard;
    } */
}
