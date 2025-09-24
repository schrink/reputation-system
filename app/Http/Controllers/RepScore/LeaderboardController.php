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
    

    // @note implemented in production at a secret url: /hall-of-fame-unreleased-test-$$$
    public function indexUpdated()
    {
        $startTime = microtime(true);
        $currentUserId = Auth::id();

        /** 
         * Getting 'category' filter based on queryParameter
         * - showing either for all categories, or just for citizen, mason, or sentinel */
        $categoryQueryParam = trim((string) request()->query('category', ''));
        
        $categoryOptions = [
            'citizen' => 1,
            'mason' => 2,
            'sentinel' => 3,
            // 'senator' => 4, // @todo 4 is the id of the senator role. include this when senator role is active on system
        ];
        $category = array_key_exists($categoryQueryParam, $categoryOptions) ? $categoryOptions[$categoryQueryParam] : null;
        
        
        /** Getting 'view' filter based on queryParameter
         * - showing either for all activities, or just for TG Mini App points */
        $activityQueryParam = trim((string) request()->query('view', ''));

        // Fetch the id of the activity that has telegram points and category of citizen
        // @todo update query when we wish to update the filter to an activity, such as 'Telegram Points' for mason category
        $telegramActivity = \App\Models\QuestActivity::where('name', 'Telegram Points')
        ->where('reputation_score_category_id', 1)
        ->first();

        $telegramActivityId = $telegramActivity ? $telegramActivity->id : null;
        $activityFilterOptions = [
            // Only include 'telegram' if $telegramActivityId is not null, meaning it is available in the system as a filter parameter
            ...($telegramActivityId !== null ? ['telegram' => $telegramActivityId] : [])
        ];
        $activityFilter = array_key_exists($activityQueryParam, $activityFilterOptions) ? $activityFilterOptions[$activityQueryParam] : null;


        /** 
         * Getting date range based on queryParameter
         * - showing either for all time, or just for a specific month */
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


        /** 1. Get users - un-ordered */
        $userQuery = User::whereNotNull('afns')
            ->whereNotNull('profile->preferredRole')
            ->whereNotNull('profile->profile_address')
            ->select('id', 'name', 'email', 'wallet_address', 'afns', 'profile', 'total_score');

        /** 2. Query param handling */

        /** 2.1 if no filters are applied, show all users ranked by total score */
        if((is_null($category) && is_null($activityFilter) && is_null($dateRange))) {
            $users = $userQuery->orderByDesc('total_score')
            ->get()
            ->map(function ($user, $index) {
                return [
                    'rank' => $index + 1,
                    'id' => $user->id,
                    'afns' => $user->afns, // Accessor handles the name logic
                    'preferredRole' => $user->profile['preferredRole'] ?? null,
                    'totalScore' => (float)$user->total_score,
                ];
            });
        } else {
            /** 2.2 if any filters are applied, we use SQL aggregation with JOINs for efficient processing */
            
            $query = DB::table('users')
                ->select([
                    'users.id',
                    'users.afns',
                    'users.profile',
                    'users.total_score',
                    DB::raw('COALESCE(SUM(quest_activity_logs.points), 0) as totalPoints')
                ])
                ->leftJoin('quest_activity_logs', function($join) use ($category, $dateRange, $activityFilter) {
                    $join->on('users.id', '=', 'quest_activity_logs.user_id')
                         ->whereNotNull('quest_activity_logs.quest_id');
                    
                    // Apply filters directly in the JOIN for better performance
                    if($category) {
                        $join->where('quest_activity_logs.reputation_score_category_id', $category);
                    }
                    if($dateRange) {
                        $join->whereBetween('quest_activity_logs.updated_at', $dateRange);
                    }
                    if($activityFilter) {
                        $join->where('quest_activity_logs.activity_id', $activityFilter);
                    }
                })
                ->whereNotNull('users.afns');
            
            // Group by user and order by total points
            $query->groupBy('users.id', 'users.afns', 'users.profile', 'users.total_score')
                  ->orderByDesc('totalPoints')
                  ->limit(1000);
            
            $results = $query->get();
            
            // Get user IDs for batch reputation score loading (if category filter is applied)
            $categoryScores = [];
            if($category && $results->isNotEmpty()) {
                $userIds = $results->pluck('id')->toArray();
                
                // Batch load reputation scores for all users at once
                $users = User::whereIn('id', $userIds)->get();
                foreach($users as $user) {
                    $scores = $user->getReputationScores();
                    $categoryScores[$user->id] = $scores[$category] ?? 0;
                }
            }
            
            // Transform results and add ranking
            $users = $results->map(function ($user, $index) use ($category, $categoryScores) {
                $profile = json_decode($user->profile, true);
                
                $result = [
                    'id' => $user->id,
                    'afns' => $user->afns,
                    'preferredRole' => $category ? $category : ($profile['preferredRole'] ?? 1),
                    'totalPoints' => (float)$user->totalPoints,
                    'rank' => $index + 1,
                ];
                
                // Add conditional fields without N+1 queries
                if (!$category) {
                    $result['totalScore'] = (float)$user->total_score;
                } else {
                    $result['categoryScore'] = $categoryScores[$user->id] ?? 0;
                }
                
                return $result;
            });
        }

        
        // return $users; //@note debug line

        // @todo check this works when there are no filters applied
        // Fetch current user's specific rank if they exist
        $currentUserRank = null;
        if ($currentUserId) {
            // Find the current user in the filtered/sorted users collection
            $currentUserIndex = $users->search(fn($user) => $user['id'] === $currentUserId);
            
            if ($currentUserIndex !== false) {
                $currentUserRank = $currentUserIndex + 1;
            }
        }
        
        $totalUsers = $users->count();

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

    // @note this is the less optimized version of the leaderboard, first one which was implemented.
    // public function indexUpdatedLessOptimized()
    // {
    //     $startTime = microtime(true);
    //     $currentUserId = Auth::id();

    //     /** 
    //      * Getting 'category' filter based on queryParameter
    //      * - showing either for all categories, or just for citizen, mason, or sentinel */
    //     $categoryQueryParam = trim((string) request()->query('category', ''));
        
    //     $categoryOptions = [
    //         'citizen' => 1,
    //         'mason' => 2,
    //         'sentinel' => 3,
    //         // 'senator' => 4, // @todo 4 is the id of the senator role. include this when senator role is active on system
    //     ];
    //     $category = array_key_exists($categoryQueryParam, $categoryOptions) ? $categoryOptions[$categoryQueryParam] : null;
        
        
    //     /** Getting 'view' filter based on queryParameter
    //      * - showing either for all activities, or just for TG Mini App points */
    //     $activityQueryParam = trim((string) request()->query('view', ''));

    //     // Fetch the id of the activity that has telegram points and category of citizen
    //     // @todo update query when we wish to update the filter to an activity, such as 'Telegram Points' for mason category
    //     $telegramActivity = \App\Models\QuestActivity::where('name', 'Telegram Points')
    //     ->where('reputation_score_category_id', 1)
    //     ->first();

    //     $telegramActivityId = $telegramActivity ? $telegramActivity->id : null;
    //     $activityFilterOptions = [
    //         // Only include 'telegram' if $telegramActivityId is not null, meaning it is available in the system as a filter parameter
    //         ...($telegramActivityId !== null ? ['telegram' => $telegramActivityId] : [])
    //     ];
    //     $activityFilter = array_key_exists($activityQueryParam, $activityFilterOptions) ? $activityFilterOptions[$activityQueryParam] : null;


    //     /** 
    //      * Getting date range based on queryParameter
    //      * - showing either for all time, or just for a specific month */
    //     $dateRangeQueryParam = trim(strtolower((string) request()->query('month', '')));
        
    //     $dateRangeOptions = [
    //         'september' => [
    //             'start' => now()->setYear(2025)->setMonth(9)->setDay(1)->startOfDay()->toISOString(),
    //             'end' => now()->setYear(2025)->setMonth(9)->endOfMonth()->endOfDay()->toISOString()
    //         ],
    //         'october' => [
    //             'start' => now()->setYear(2025)->setMonth(10)->setDay(1)->startOfDay()->toISOString(),
    //             'end' => now()->setYear(2025)->setMonth(10)->endOfMonth()->endOfDay()->toISOString()
    //         ],
    //         'november' => [
    //             'start' => now()->setYear(2025)->setMonth(11)->setDay(1)->startOfDay()->toISOString(),
    //             'end' => now()->setYear(2025)->setMonth(11)->endOfMonth()->endOfDay()->toISOString()
    //         ],
    //         'december' => [
    //             'start' => now()->setYear(2025)->setMonth(12)->setDay(1)->startOfDay()->toISOString(),
    //             'end' => now()->setYear(2025)->setMonth(12)->endOfMonth()->endOfDay()->toISOString()
    //         ],
    //     ];

    //     $dateRange = array_key_exists($dateRangeQueryParam, $dateRangeOptions) ? $dateRangeOptions[$dateRangeQueryParam] : null;


    //     /** 1. Get users - un-ordered */
    //     $userQuery = User::whereNotNull('afns')
    //         ->whereNotNull('profile->preferredRole')
    //         ->whereNotNull('profile->profile_address')
    //         ->select('id', 'name', 'email', 'wallet_address', 'afns', 'profile', 'total_score');

    //     /** 2. Query param handling */

    //     /** 2.1 if no filters are applied, show all users ranked by total score */
    //     if((is_null($category) && is_null($activityFilter) && is_null($dateRange))) {
    //         $users = $userQuery->orderByDesc('total_score')
    //         ->get()
    //         ->map(function ($user, $index) {
    //             return [
    //                 'rank' => $index + 1,
    //                 'id' => $user->id,
    //                 'afns' => $user->afns, // Accessor handles the name logic
    //                 'preferredRole' => $user->profile['preferredRole'] ?? null,
    //                 'totalScore' => (float)$user->total_score,
    //             ];
    //         });
    //     } else {
    //         /** 2.2 if any filters are applied, we fetch questActivityLogs for further processing */
    //         $users = $userQuery->with(['questActivityLogs' => function ($query) use ($category, $dateRange, $activityFilter) {
    //             if($category) {
    //                 $query->where('reputation_score_category_id', $category); // filter out points earned outside of the category filter
    //             }
    //             if($dateRange) {
    //                 $query->whereBetween('quest_activity_logs.updated_at', $dateRange); // filter out points earned outside of the dateRange filter
    //             }
    //             if($activityFilter) {
    //                 $query->where('activity_id', $activityFilter); // filter out points earned outside of the activityFilter filter
    //             }

    //             $query->whereNotNull('quest_id');
    //             return $query;
    //         }])
    //         ->get()
    //         ->map(function ($user) use ($category) {
    //             return [
    //                 'id' => $user->id,
    //                 'afns' => $user->afns, // Accessor handles the name logic
    //                 'preferredRole' => $category ? $category : ($user->profile['preferredRole'] ?? null), // if $category is applied, use $category as preferredRole (as we are showing the score all users have in a specific category, not users who have selected their preferredRole as $category), otherwise use the preferredRole from the user's profile
    //                 'totalPoints' => $user->questActivityLogs->sum('points'), // aggregating points earned for each activity matching query above
    //                 // @note these are the new fields added to the user object, instead of totalScore and categoryScore, as they are more accurate and specific to the filtered view
    //                 // If no category filter is applied, include the user's overall total score
    //                 ...(!$category ? ['totalScore' => (float)$user->total_score] : []),
    //                 // If a category filter is applied, include the user's score for that specific category
    //                 ...($category ? ['categoryScore' => $user->getReputationScores()[$category]] : []),
    //             ];
    //         })
    //         ->sortByDesc('totalPoints')->values()->take(1000)
    //         ->map(function ($user, $index) {
    //             $user['rank'] = $index + 1;
    //             return $user;
    //         });
    //     }

        
    //     // return $users; //@note debug line

    //     // @todo check this works when there are no filters applied
    //     // Fetch current user's specific rank if they exist
    //     $currentUserRank = null;
    //     if ($currentUserId) {
    //         // Find the current user in the filtered/sorted users collection
    //         $currentUserIndex = $users->search(fn($user) => $user['id'] === $currentUserId);
            
    //         if ($currentUserIndex !== false) {
    //             $currentUserRank = $currentUserIndex + 1;
    //         }
    //     }
        
    //     $totalUsers = $users->count();

    //     // Initialize variables for slicing the leaderboard
    //     $topUsers = collect();
    //     $middleUsers = collect();
    //     $lastUsers = collect();
    //     $hasMoreBeforeMiddle = false;
    //     $hasMoreAfterMiddle = false;

    //     // Logic to determine which sections of the leaderboard to show
    //     if ($currentUserIndex !== false && $currentUserIndex < 10) {
    //         // 1) User is in the top 10: Show top 15, bottom 5
    //         $topUsers = $users->take(15);
    //         $hasMoreAfterMiddle = $totalUsers > 15;
    //         if ($totalUsers > 15) { // Only show last users if they don't overlap with top 15
    //             $lastUsers = $users->slice(-5);
    //         }
    //     } elseif ($currentUserIndex !== false && $currentUserIndex >= 10 && $currentUserIndex < 15) {
    //         // 2) User is Rank 11-15: Show top 10, middle 5 (ranks 11-15), bottom 5
    //         $topUsers = $users->take(10);
    //         $middleUsers = $users->slice(10, 5);
    //         $hasMoreBeforeMiddle = true; // Always true since top 10 exists
    //         $hasMoreAfterMiddle = $totalUsers > 15;
    //         if ($totalUsers > 15) { // Only show last users if they don't overlap with middle section
    //             $lastUsers = $users->slice(-5);
    //         }
    //     } elseif ($currentUserIndex !== false && $currentUserIndex >= 15 && $currentUserIndex < $totalUsers - 5) {
    //         // 3) User is in the middle (Rank 16 to Total-6): Show top 10, 5 users around current, bottom 5
    //         $topUsers = $users->take(10);
    //         $middleUsers = $users->slice(max(10, $currentUserIndex - 2), 5); // Ensure middle starts after top 10
    //         $hasMoreBeforeMiddle = true; // Always true since top 10 exists
    //         $hasMoreAfterMiddle = true; // Always true since bottom 5 exists and is separate
    //         $lastUsers = $users->slice(-5);
    //     } elseif ($currentUserIndex !== false) { // User is in the last 5 or $totalUsers <= 15 etc.
    //         // 4) User is in the bottom 5: Show top 10, bottom 5
    //         $topUsers = $users->take(10);
    //         $hasMoreBeforeMiddle = $totalUsers > 10; // True if there are users between top 10 and bottom 5
    //         $lastUsers = $users->slice(-5);
    //     } else {
    //         // Fallback if user not found or not ranked (e.g., doesn't meet criteria)
    //         $topUsers = $users->take(15);
    //         $hasMoreAfterMiddle = $totalUsers > 15;
    //         if ($totalUsers > 15) {
    //              $lastUsers = $users->slice(-5);
    //         }
    //     }

    //     $endTime = microtime(true);
    //     $executionTime = round($endTime - $startTime, 2);

    //     if($executionTime >= 1.0){ // Lowered threshold for logging warning
    //         Log::warning('Slow Leaderboard load time', [
    //             'route' => '/hall-of-fame',
    //             'method' => 'LeaderboardController@index',
    //             'execution_time_seconds' => $executionTime
    //         ]);
    //     }

    //     return Inertia::render('RepScore/LeaderboardNew', [
    //         'title' => 'Hall of Fame',
    //         'topUsers' => $topUsers->values(),
    //         'middleUsers' => $middleUsers->values(),
    //         'lastUsers' => $lastUsers->values(),
    //         'hasMoreBeforeMiddle' => $hasMoreBeforeMiddle,
    //         'hasMoreAfterMiddle' => $hasMoreAfterMiddle,
    //     ]);
    // }
}
