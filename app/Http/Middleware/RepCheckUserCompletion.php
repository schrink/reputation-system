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
            // Allow access to /name-service
        } elseif (empty($user->profile['profile_address'])) {
            if (!$request->is('generate-identity') && !$request->is('generate-identity/*')) {
                return redirect('/generate-identity');
            }
            // Allow access to /generate-identity
            if ($request->is('name-service') || $request->is('name-service/*')) {
                // Prevent access to /name-service if afns is set
                return redirect('/generate-identity');
            }
        } elseif (empty($user->profile['preferredRole'])) {
            if (!$request->is('select-role') && !$request->is('select-role/*')) {
                return redirect('/select-role');
            }
            // Allow access to /select-role
            if ($request->is('name-service') || $request->is('name-service/*') || $request->is('generate-identity') || $request->is('generate-identity/*')) {
                // Prevent access to previous steps
                return redirect('/select-role');
            }
        } else {
            // All steps completed, prevent access to onboarding routes
            if ($request->is('name-service') || $request->is('name-service/*') ||
                $request->is('generate-identity') || $request->is('generate-identity/*') ||
                $request->is('select-role') || $request->is('select-role/*')) {
                return redirect('/dashboard');
            }
        }

        return $next($request);
    }
}
