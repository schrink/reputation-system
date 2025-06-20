<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class LeaderboardController extends Controller
{
    private const CACHE_KEY_LEADERBOARD = 'leaderboard_data';
    private const CACHE_TTL_LEADERBOARD = 300; // 5 minutes

    public function index()
    {
        $startTime = microtime(true); // Start measuring time
        $currentUserId = Auth::id();

        // Check if this is a partial reload for heavy data
        $isPartialReload = request()->header('X-Inertia-Partial-Data') !== null;
        $loadHeavyData = !$isPartialReload || 
                        (str_contains(request()->header('X-Inertia-Partial-Data'), 'topUsers') ||
                         str_contains(request()->header('X-Inertia-Partial-Data'), 'middleUsers') ||
                         str_contains(request()->header('X-Inertia-Partial-Data'), 'lastUsers'));

        // Log for debugging
        Log::info('Leaderboard request', [
            'isPartialReload' => $isPartialReload,
            'loadHeavyData' => $loadHeavyData,
            'partialData' => request()->header('X-Inertia-Partial-Data')
        ]);

        if (!$loadHeavyData) {
            // Return minimal data for initial load
            return Inertia::render('RepScore/Leaderboard', [
                'topUsers' => [],
                'middleUsers' => [],
                'lastUsers' => [],
                'hasMoreBeforeMiddle' => false,
                'hasMoreAfterMiddle' => false,
            ]);
        }

        // Fetch the entire sorted and ranked user list from cache or generate it
        $users = Cache::remember(self::CACHE_KEY_LEADERBOARD, self::CACHE_TTL_LEADERBOARD, function () use ($currentUserId) {
            Log::info('Generating leaderboard data...'); // Log cache miss
            
            // Fetch users that should be on the leaderboard
            $leaderboardUsers = User::with('socialAccounts:user_id,provider,provider_id') // Select only necessary columns
                ->whereNotNull('afns')
                ->whereNotNull('profile->preferredRole')
                ->whereNotNull('profile->profile_address')
                ->select('id', 'name', 'afns', 'profile') // Select only necessary columns
                ->get();

            // Fetch IDs of users followed by the current user in one go
            $followingIds = collect();
            if ($currentUserId) {
                $currentUser = User::find($currentUserId);
                if ($currentUser) {
                    // Fetch the collection of followed users first, then pluck IDs
                    $followingUsers = $currentUser->followings;
                    $followingIds = $followingUsers->pluck('id');
                }
            }

            $mappedUsers = $leaderboardUsers->map(function ($user) use ($followingIds) {
                $scores = $user->getReputationScores();
                // Avoid division by zero if scores array is empty
                $totalScore = count($scores) > 0 ? array_sum($scores) / count($scores) : 0;

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'afns' => $user->afns,
                    'totalScore' => $totalScore,
                    // 'scores' => $scores, // Avoid sending all scores unless needed by frontend
                    'preferredRole' => $user->profile['preferredRole'] ?? null,
                    'isFollowed' => $followingIds->contains($user->id), // Efficient check
                    // 'socialAccounts' => $user->socialAccounts->map(function ($socialAccount) { // Simplified social accounts if needed
                    //     return [
                    //         'provider' => $socialAccount->provider,
                    //     ];
                    // }),
                    'rank' => null, // Rank will be assigned after sorting
                ];
            })
            ->sortByDesc('totalScore')
            ->values();

            // Assign ranks
            return $mappedUsers->map(function ($user, $index) {
                $user['rank'] = $index + 1;
                return $user;
            });
        });

        // Find the current user's index in the cached list
        $currentUserIndex = $users->search(fn($user) => $user['id'] === $currentUserId);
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
                'execution_time_seconds' => $executionTime,
                'cache_hit' => Cache::has(self::CACHE_KEY_LEADERBOARD) // Check if cache was hit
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
}
