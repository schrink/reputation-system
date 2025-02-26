<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class LeaderboardController extends Controller
{
    public function index()
    {
        $startTime = microtime(true); // Start measuring time

        $currentUser = Auth::user();

        // Fetch and sort all users by total score in descending order
        $users = User::with('socialAccounts')
            ->where('afns', '!=', null)
            ->where('profile->preferredRole', '!=', null)
            ->where('profile->profile_address', '!=', null)
            ->get()
            ->map(function ($user) {
                $scores = $user->getReputationScores();
                $totalScore = array_sum($scores) / count($scores);

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'afns' => $user->afns,
                    'totalScore' => $totalScore,
                    'scores' => $scores,
                    'preferredRole' => $user->profile['preferredRole'] ?? null,
                    'isFollowed' => Auth::user()->isFollowing($user),
                    'socialAccounts' => $user->socialAccounts->map(function ($socialAccount) {
                        return [
                            'provider' => $socialAccount->provider,
                            'provider_id' => $socialAccount->provider_id,
                        ];
                    }),
                    'rank' => null,
                ];
            })
            ->sortByDesc('totalScore')
            ->values();

        // Assign ranks to each user
        $users = $users->map(function ($user, $index) {
            $user['rank'] = $index + 1; // Assign the rank starting from 1
            return $user;
        });

        $currentUserIndex = $users->search(fn($user) => $user['id'] === $currentUser->id);
        $totalUsers = $users->count();

        // Initialize the variables to return
        $topUsers = $users->take(10);
        $middleUsers = collect();
        $hasMoreBeforeMiddle = false;
        $hasMoreAfterMiddle = false;
        $lastUsers = collect();

        if ($currentUserIndex < 10) {
            // 1) If the user is in the top 10, show the first 15 users and indicate that more users exist.
            $topUsers = $users->take(15);
            $hasMoreAfterMiddle = $totalUsers > 15;
            $lastUsers = $users->slice(-5);

        } elseif ($currentUserIndex >= 10 && $currentUserIndex < 15) {
            // 2) If the user is ranked between 11th and 15th place (indexes 10-14),
            // show a fixed middle section displaying ranks 11-15.
            $middleUsers = $users->slice(10, 5);

            // Indicate that more users exist before and after this section.
            $hasMoreBeforeMiddle = true;
            $hasMoreAfterMiddle = true;
            $lastUsers = $users->slice(-5);

        } elseif ($currentUserIndex >= 15 && $currentUserIndex < $totalUsers - 5) {
            // 3) If the user is in the general middle section (rank 16 and beyond, excluding the last 5),
            // show 5 users centered around the current user.
            $middleUsers = $users->slice(
                max(0, $currentUserIndex - 2),
                5
            );

            // Indicate that more users exist before and after this section.
            $hasMoreBeforeMiddle = true;
            $hasMoreAfterMiddle = true;
            $lastUsers = $users->slice(-5);

        } else {
            // 4) If the user is in the last 5 ranks, only show the last 5 users
            // and indicate that there are more users before them.
            $lastUsers = $users->slice(-5);
            $hasMoreBeforeMiddle = true;
        }

        $endTime = microtime(true);
        $executionTime = round($endTime - $startTime, 2);

        if($executionTime >= 2.5){ // logging error if execution time is longer than 2.5 seconds
            Log::error('Long page load time', [
                'route' => '/hall-of-fame',
                'method'=>'LeaderboardController@index',
                'excecution_time_in_seconds' => $executionTime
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
