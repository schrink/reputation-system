<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class RepRedirectIfAuthenticated
{
    public function handle($request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();

            // Check if this is an OAuth authorization request
            if ($request->is('oauth/authorize') || $request->path() === 'oauth/authorize') {
                // Allow OAuth authorization to proceed for authenticated users
                return $next($request);
            }

            if (empty($user->afns)) {
                return redirect('/name-service');
            }

            if (empty($user->profile['preferredRole'])) {
                return redirect('/select-role');
            }

            return redirect('/dashboard');
        }

        return $next($request);
    }
}
