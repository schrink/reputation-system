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
                ];
            })->sortByDesc('totalScore')->values();

        return Inertia::render('RepScore/Leaderboard', [
            'title' => 'Hall of Fame',
            'users' => $users,
        ]);
    }
}
