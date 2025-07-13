<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Log;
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
        // Check for post_login_redirect first (from frontend)
        if ($request->session()->has('post_login_redirect')) {
            $redirectUrl = $request->session()->pull('post_login_redirect');
            
            Log::info('CheckPostLoginRedirect: Found post_login_redirect', [
                'redirect_url' => $redirectUrl,
                'current_path' => $request->path(),
                'user_id' => auth()->id()
            ]);
            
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
                
                Log::info('CheckPostLoginRedirect: Redirect decision', [
                    'redirect_url' => $redirectUrl,
                    'is_onboarding_route' => $isOnboardingRoute,
                    'will_redirect' => !$isOnboardingRoute
                ]);
                
                // Only redirect for OAuth or external URLs, not onboarding routes
                if (!$isOnboardingRoute) {
                    Log::info('CheckPostLoginRedirect: Redirecting to', ['url' => $redirectUrl]);
                    return Redirect::to($redirectUrl);
                } else {
                    Log::info('CheckPostLoginRedirect: Skipping redirect (onboarding route)', ['url' => $redirectUrl]);
                }
            }
        }
        // Check for Laravel's intended URL (OAuth or other)
        elseif ($request->session()->has('url.intended') && auth()->check()) {
            $intendedUrl = $request->session()->get('url.intended');
            
            Log::info('CheckPostLoginRedirect: Found intended URL (user authenticated)', [
                'intended_url' => $intendedUrl,
                'current_path' => $request->path(),
                'user_id' => auth()->id()
            ]);
            
            // Check if it's an OAuth URL or onboarding route
            $onboardingRoutes = ['/name-service', '/generate-identity', '/select-role', '/social-onboarding'];
            $isOnboardingRoute = false;
            
            foreach ($onboardingRoutes as $route) {
                if (Str::startsWith($intendedUrl, $route)) {
                    $isOnboardingRoute = true;
                    break;
                }
            }
            
            // Only redirect if it's NOT an onboarding route (OAuth URLs are fine)
            if (!$isOnboardingRoute) {
                Log::info('CheckPostLoginRedirect: Using Laravel intended redirect', ['url' => $intendedUrl]);
                return Redirect::intended(route('rep.dashboard'));
            } else {
                Log::info('CheckPostLoginRedirect: Skipping intended redirect (onboarding route)', ['url' => $intendedUrl]);
                $request->session()->forget('url.intended'); // Clear it so we don't loop
            }
        } else {
            Log::info('CheckPostLoginRedirect: No redirect URLs found', [
                'current_path' => $request->path(),
                'user_id' => auth()->id(),
                'has_intended' => $request->session()->has('url.intended')
            ]);
        }
        
        return $next($request);
    }
}
