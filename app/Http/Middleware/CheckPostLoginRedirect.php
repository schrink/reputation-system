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
                // Only redirect if it's NOT an onboarding route
                // This prevents conflicts with Rep middleware that also handles onboarding redirects
                $onboardingRoutes = ['/name-service', '/generate-identity', '/select-role', '/social-onboarding'];
                $isOnboardingRoute = false;
                
                foreach ($onboardingRoutes as $route) {
                    if (Str::startsWith($redirectUrl, $route)) {
                        $isOnboardingRoute = true;
                        break;
                    }
                }
                
                // Only redirect for OAuth or external URLs, not onboarding routes
                if (!$isOnboardingRoute) {
                    return Redirect::to($redirectUrl);
                }
            }
        }
        
        return $next($request);
    }
}
