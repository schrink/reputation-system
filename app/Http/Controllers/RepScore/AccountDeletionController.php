<?php

namespace App\Http\Controllers\RepScore;

use App\Actions\Jetstream\DeleteUser;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AccountDeletionController extends Controller
{
    /**
     * Delete the currently authenticated user's account.
     * Allows deletion without password when the user has no password set.
     */
    public function destroy(Request $request, DeleteUser $deleter)
    {
        $user = $request->user();

        // If the user has an email and password, require password confirmation.
        // If there is no email (REP without email) or no password, require AFNS confirmation instead.
        if (!is_null($user->email) && !empty($user->getRawOriginal('password'))) {
            $request->validate([
                'password' => ['required', 'current_password'],
            ]);
        } else {
            $request->validate([
                'afns_confirmation' => ['required', 'string'],
            ]);

            if (strtolower($request->input('afns_confirmation')) !== strtolower((string) $user->afns)) {
                throw ValidationException::withMessages([
                    'afns_confirmation' => 'AFNS confirmation does not match your AFNS.',
                ]);
            }
        }

        $deleter->delete($user);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Force client-side redirect for Inertia requests
        if ($request->header('X-Inertia')) {
            return Inertia::location(route('rep.index'));
        }

        return redirect()->route('rep.index');
    }
}




