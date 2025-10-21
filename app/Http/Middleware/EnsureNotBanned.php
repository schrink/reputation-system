<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureNotBanned
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user && $user->isBanned()) {
            // Ensure user only sees the banned page
            if (!$request->is('banned')) {
                return redirect('/banned');
            }
        }

        return $next($request);
    }
}



