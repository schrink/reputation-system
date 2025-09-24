<?php

namespace App\Http\Controllers\RepScore;

use App\Actions\Jetstream\DeleteUser;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class AccountDeletionController extends Controller
{
    /**
     * Delete the currently authenticated user's account.
     * Allows deletion without password when the user has no password set.
     */
    public function destroy(Request $request, DeleteUser $deleter)
    {
        $user = $request->user();

        // If the user has a password, require confirmation. Otherwise, allow without password.
        if (!empty($user->password)) {
            $request->validate([
                'password' => ['required', 'current_password'],
            ]);
        }

        $deleter->delete($user);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}




