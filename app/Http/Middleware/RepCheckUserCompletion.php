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

        // If the user has completed all steps, redirect to dashboard
        if (!empty($user->afns) && !empty($user->profile['profile_address']) && !empty($user->profile['preferredRole'])) {
            return redirect('/dashboard');
        }

        // Enforce sequential access to steps and prevent access to completed steps
        if (empty($user->afns)) {
            if (!$request->is('name-service') && !$request->is('name-service/*')) {
                return redirect('/name-service');
            }
        } else {
            // Prevent access to /name-service if afns is already set
            if ($request->is('name-service') || $request->is('name-service/*')) {
                return redirect('/generate-identity');
            }
        }

        if (empty($user->profile['profile_address'])) {
            if (!$request->is('generate-identity') && !$request->is('generate-identity/*')) {
                return redirect('/generate-identity');
            }
        } else {
            // Prevent access to /generate-identity if profile_address is set
            if ($request->is('generate-identity') || $request->is('generate-identity/*')) {
                return redirect('/select-role');
            }
        }

        if (empty($user->profile['preferredRole'])) {
            if (!$request->is('select-role') && !$request->is('select-role/*')) {
                return redirect('/select-role');
            }
        } else {
            // Prevent access to /select-role if preferredRole is set
            if ($request->is('select-role') || $request->is('select-role/*')) {
                return redirect('/dashboard');
            }
        }

        return $next($request);
    }
}
