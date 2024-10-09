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

        if (empty($user->afns)) {
            return redirect('/name-service');
        }

        if (empty($user->profile['preferredRole'])) {
            return redirect('/select-role');
        }

        return $next($request);
    }
}
