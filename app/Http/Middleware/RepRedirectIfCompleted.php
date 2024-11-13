<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class RepRedirectIfCompleted
{
    public function handle($request, Closure $next)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('rep.index');
        }

        if ($user->wallet_address == null) {
            Auth::logout();
            return redirect()->route('rep.index');
        }

        // If user hasn't completed their profile, redirect to the next required step
        if (empty($user->afns)) {
            return redirect('/name-service');
        }

        if (empty($user->profile['profile_address'])) {
            return redirect('/generate-identity');
        }

        if (empty($user->profile['preferredRole'])) {
            return redirect('/select-role');
        }

        return $next($request);
    }
}
