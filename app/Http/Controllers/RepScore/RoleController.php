<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\ReputationScoreCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class RoleController extends Controller
{
    public function select()
    {
        $categories = ReputationScoreCategory::all()->map(function ($category) {
            $avatarUrls = $category->getAvatarConversionUrls();
            
            // Provide fallback URLs if no media found
            if (!$avatarUrls) {
                $avatarUrls = [
                    '30px' => '/placeholder-role.png',
                    '40px' => '/placeholder-role.png',
                    '146px' => '/placeholder-role.png',
                    '180px' => '/placeholder-role.png',
                    '240px' => '/placeholder-role.png',
                    '400px' => '/placeholder-role.png',
                    '422px' => '/placeholder-role.png',
                    'original' => '/placeholder-role.png'
                ];
            }
            
            $category->avatar_urls = $avatarUrls;
            return $category;
        });
        return Inertia::render('RepScore/SelectRole', [
            'title' => 'Select Preferred Role',
            'cards' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        if ($request->input('selectedCard')) {
            $user = Auth::user();
            $user->update([
                'profile->preferredRole' => $request->input('selectedCard'),
            ]);

            // Invalidate per-user dashboard cache so UI reflects the new role immediately
            $cacheKey = "dashboard_data_user_{$user->id}";
            Cache::forget($cacheKey);
        }

        return redirect()->route('rep.dashboard')->with('success', 'Role updated successfully.');
    }
}

