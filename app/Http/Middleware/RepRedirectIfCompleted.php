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


        if ($user && $user->wallet_address == null) {
            Auth::logout();
            return redirect()->route('rep.index');
        }
//
//        if ($user && $user->wallet_address) {
//             return redirect()->route('rep.generateIdentity');
//        }
//
//         if ($user && $user->walle_address && isset($user->profile['preferredRole'])) {
//             return redirect()->route('rep.selectRole');
//        }


        if (!empty($user->afns) && !empty($user->wallet_address) && isset($user->profile['preferredRole']) && !empty($user->profile['preferredRole']) && isset($user->profile['profile_address']) && !empty($user->profile['profile_address'])) {
            return redirect('/dashboard');
        }

        return $next($request);
    }
}
