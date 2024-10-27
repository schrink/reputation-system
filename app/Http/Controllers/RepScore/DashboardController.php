<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $user['reputationScore'] = $user->getReputationCategoryData();

        return Inertia::render('RepScore/Dashboard', [
            'title' => 'Reputation System Dashboard',
            'user' => $user,
            'badges' => [1, 2, 3],
            'badges_total' => 20,
        ]);
    }
}
