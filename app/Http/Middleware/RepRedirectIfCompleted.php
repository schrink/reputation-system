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

        if($user && $user->wallet_address == null) {
            Auth::logout();
            return redirect()->route('rep.index');
        }

        if (!empty($user->afns) && !empty($user->wallet_address) && !empty($user->profile['preferredRole'] && !empty($user->profile['profile_address']))) {
            return redirect('/profile');
        }

        return $next($request);
    }
}
