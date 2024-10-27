<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class LeaderboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $reputationScoreCategory = $user->getReputationCategoryData();

        return Inertia::render('RepScore/Leaderboard', [
            'title' => 'Hall of Fame',
            'reputationScoreCategory' => $reputationScoreCategory,
        ]);
    }
}
