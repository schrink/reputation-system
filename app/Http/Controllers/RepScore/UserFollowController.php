<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserFollowController extends Controller
{
    public function toggleFollow(Request $request, User $user)
    {
        $authUser = $request->user();

        // Toggle follow/unfollow
        if ($authUser->isFollowing($user)) {
            $authUser->unfollow($user);
            $followed = false;
        } else {
            $authUser->follow($user);
            $followed = true;
        }

        return response()->json([
            'followed' => $followed,
        ]);
    }
}
