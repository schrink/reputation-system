<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class RepCheckUserCompletion
{
    public function handle($request, Closure $next)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('rep.index');
        }

        // Prevent access to /name-service if afns is already set
        if ($request->is('name-service') && !empty($user->afns)) {
            return redirect('/dashboard');
        }

        // Prevent access to /generate-identity if profile_address is set
        if ($request->is('generate-identity') && !empty($user->profile['profile_address'])) {
            return redirect('/dashboard');
        }

        if ($request->is('select-role') && !empty($user->profile['preferredRole'])) {
            return redirect('/dashboard');
        }

        if (empty($user->afns)) {
            return redirect('/name-service');
        }

        if (empty($user->profile['preferredRole'])) {
            return redirect('/select-role');
        }

        if (empty($user->profile['profile_address'])) {
            return redirect('/generate-identity');
        }

        return $next($request);
    }
}
