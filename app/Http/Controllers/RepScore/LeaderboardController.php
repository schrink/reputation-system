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

    // @note currently no longer implemented in production
    /* public function index()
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
    } */
    

    // @note currently implemented in production for displaying the leaderboard
    public function indexUpdated()
    {
        $startTime = microtime(true);
        $currentUserId = Auth::id();

        // sleep(1);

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
            '2025-09', // September 2025
            '2025-10', // October 2025
            '2025-11', // November 2025
            '2025-12', // December 2025
        ];

        $datePeriod = in_array($dateRangeQueryParam, $dateRangeOptions) ? $dateRangeQueryParam : null;

        // Rule adjustments based on requested behavior:
        // - When viewing Telegram points: ignore category and date filters
        // - When viewing Total Score with All categories: ignore month filter (all_time only)
        if (!is_null($activityFilter)) {
            $category = null;
            $datePeriod = null;
        } elseif (is_null($category)) { // category = All
            $datePeriod = null; // month should not apply for All + Total Score
        }



        /** 1. Get users - un-ordered */
        $userQuery = User::notBanned()
            ->whereNotNull('afns')
            ->whereNotNull('profile->preferredRole')
            ->whereNotNull('profile->profile_address')
            ->select('id', 'name', 'email', 'wallet_address', 'afns', 'profile', 'total_score');

        /** 2. Query param handling */

        /** 2.1 if no filters are applied OR Category All is selected, use users table directly (same as old leaderboard) */
        if((is_null($category) && is_null($activityFilter) && is_null($datePeriod))) {
            $results = DB::table('users')
                ->select([
                    'users.id',
                    'users.afns',
                    'users.profile',
                    'users.total_score',
                    DB::raw('0 as totalPoints'), // Keep for compatibility but not used for ranking
                ])
                
                ->whereNull('users.banned_at')
                ->whereNotNull('users.afns')
                ->whereNotNull('users.profile->preferredRole')
                ->whereNotNull('users.profile->profile_address')

                ->orderByDesc('users.total_score')
                ->limit(1000)
                ->get();

            $users = $results->map(function ($user, $index) {
                $profile = json_decode($user->profile, true);
                return [
                    'id' => $user->id,
                    'afns' => $user->afns,
                    'preferredRole' => $profile['preferredRole'] ?? 1,
                    'preferredGender' => $profile['preferredGender'] ?? NULL,
                    'totalPoints' => (float)$user->totalPoints,
                    'totalScore' => (float)$user->total_score,
                    'rank' => $index + 1,
                ];
            });
        } else {
            /** 2.2 if any filters are applied, use pre-aggregated points_by_filter_entries for efficient processing */
            // IMPORTANT: Avoid double counting by never mixing category aggregates (activity_id NULL)
            // with per-activity rows. Strategy:
            // - If a specific activity is selected -> use that exact activity_id
            // - Else if a specific category is selected -> use ONLY the category aggregate (activity_id NULL)
            // - Else (no category, but a date filter applied) -> use ONLY the global aggregate (category_id NULL, activity_id NULL)

            $query = DB::table('points_by_filter_entries as p')
                ->where('p.points', '>', 0)
                
                ->join('users', 'users.id', '=', 'p.user_id')
                ->whereNull('users.banned_at')
                ->whereNotNull('users.afns')
                ->whereNotNull('users.profile->preferredRole')
                ->whereNotNull('users.profile->profile_address')

                ->select([
                    'users.id',
                    'users.afns',
                    'users.profile',
                    'users.total_score',
                    DB::raw('COALESCE(p.points, 0) as totalPoints'),
                ]);

            // Category filter: specific id or all (NULL)
            $isCategoryFilterApplied = !is_null($category);
            if ($isCategoryFilterApplied) {
                $query->where('p.category_id', $category);
            } else {
                $query->whereNull('p.category_id');
            }

            // Date period: honor month filter if provided; otherwise use all-time (NULL)
            $isDateFilterApplied = !is_null($datePeriod);
            if ($isDateFilterApplied) {
                $query->where('p.date_period', $datePeriod);
            } else {
                $query->whereNull('p.date_period');
            }

            // Activity handling to prevent double counting
            if (!is_null($activityFilter)) {
                // Specific activity requested: lock to that activity
                $query->where('p.activity_id', $activityFilter);

                // If the activity is Telegram Points, include raw TG points from proofs and sort by it
                $telegramActivityIdCheck = $telegramActivityId; // readability
                if ($telegramActivityIdCheck && $activityFilter === $telegramActivityIdCheck) {
                    $tgSub = DB::table('quest_step_completions as qsc')
                        ->join('quest_steps as qs', 'qs.id', '=', 'qsc.quest_step_id')
                        ->where('qs.script_path', 'TelegramApiVerifier')
                        ->where('qsc.status', 'completed')
                        ->selectRaw(
                            'qsc.user_id as user_id, MAX(CAST(JSON_UNQUOTE(JSON_EXTRACT(qsc.proofs, \'$.tg_points\')) AS UNSIGNED)) as tg_points'
                        )
                        ->groupBy('qsc.user_id');

                    $query->leftJoinSub($tgSub, 'tg', function ($join) {
                        $join->on('tg.user_id', '=', 'users.id');
                    });

                    $results = $query
                        ->addSelect(DB::raw('COALESCE(tg.tg_points, 0) as tgPoints'))
                        ->orderByDesc(DB::raw('COALESCE(tg.tg_points, 0)'))
                        ->orderByDesc('p.points') // tiebreaker by converted rep points
                        ->limit(1000)
                        ->get();
                } else {
                    $results = $query
                        ->orderByDesc('p.points')
                        ->limit(1000)
                        ->get();
                }
            } else {
                // Total view (no specific activity): use ONLY aggregate rows (activity_id IS NULL)
                $results = $query
                    ->whereNull('p.activity_id')
                    // Sorting rule:
                    // - If category is All -> sort by users.total_score (avg score)
                    // - Else -> sort by points
                    ->when(!$isCategoryFilterApplied, function($q) {
                        return $q->orderByDesc('users.total_score');
                    }, function($q) {
                        return $q->orderByDesc('p.points');
                    })
                    ->limit(1000)
                    ->get();
            }
            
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
            $users = $results->map(function ($user, $index) use ($category, $categoryScores, $activityFilter, $telegramActivityId) {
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
                // When viewing Telegram activity, include raw TG points pulled from proofs
                if (!is_null($activityFilter) && $telegramActivityId && $activityFilter === $telegramActivityId) {
                    $result['tgPoints'] = (int)($user->tgPoints ?? 0);
                }
                
                return $result;
            });
        }

        
        // return $users; //@note debug line

        // @todo check this works when there are no filters applied
        // Fetch current user's specific rank if they exist
        $currentUserRank = null;
        $currentUserIndex = false; // default for unauthenticated users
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
                'route' => '/hall-of-fame-unreleased-test-$$$',
                'method' => 'LeaderboardController@indexUpdated',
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
}
