<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class LeaderboardController extends Controller
{
    public function index()
    {

        return Inertia::render('RepScore/Leaderboard', [
            'title' => 'Hall of Fame'
        ]);
    }
}
