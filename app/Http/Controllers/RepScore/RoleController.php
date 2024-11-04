<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\ReputationScoreCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class RoleController extends Controller
{
    public function select()
    {
        $categories = ReputationScoreCategory::all()->map(function ($category) {
            $category->avatar_urls = $category->getAvatarConversionUrls(); // Use default avatar or specify a range if needed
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
        }

        return redirect()->route('rep.dashboard')->with('success', 'Role updated successfully.');
    }
}

