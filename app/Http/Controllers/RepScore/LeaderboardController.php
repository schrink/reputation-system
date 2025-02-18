<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class LeaderboardController extends Controller
{
    public function index()
    {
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

        if ($currentUserIndex !== false) {
            // Rule 1: If the user is in the top 10, show the first 15 and an indicator for more users
            if ($currentUserIndex < 10) {
                $topUsers = $users->take(15);
                $hasMoreAfterMiddle = $totalUsers > 15;
                $lastUsers = $users->slice(-5);
                // Rule 2: If the user is in the middle, show the first 10, an indicator, the user's group, and another indicator
            } elseif ($currentUserIndex >= 10 && $currentUserIndex < $totalUsers - 5) {
                $middleUsers = $users->slice(max(0, $currentUserIndex - 2), 5);
                $hasMoreBeforeMiddle = true;
//                $hasMoreAfterMiddle = $currentUserIndex + 2 < $totalUsers - 1;
                $hasMoreAfterMiddle = true;
                $lastUsers = $users->slice(-5);

                // Rule 3: If the user is in the last 5, show the first 10, an indicator, and the last 5
            } elseif ($currentUserIndex >= $totalUsers - 5) {
                $lastUsers = $users->slice(-5);
                $hasMoreBeforeMiddle = true;
            }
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
