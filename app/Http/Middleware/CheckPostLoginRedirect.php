<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;

class CheckPostLoginRedirect
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has('post_login_redirect')) {
            $redirectUrl = $request->session()->pull('post_login_redirect');
            
            if ($redirectUrl && (Str::startsWith($redirectUrl, '/') || Str::startsWith($redirectUrl, config('app.url')))) {
                 return Redirect::to($redirectUrl);
            }
        }
        
        return $next($request);
    }
}
