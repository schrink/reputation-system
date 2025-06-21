<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\User;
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
}
