<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RememberOAuthIntent
{
    /**
     * Handle an incoming request.
     * This middleware captures OAuth authorize URLs before auth middleware redirects to login
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if this is an OAuth authorize request
        if ($request->is('oauth/authorize') && !auth()->check()) {
            $fullUrl = $request->fullUrl();
            
            // Store the OAuth URL in session for later use
            session(['oauth_intended_url' => $fullUrl]);
            
            Log::info('RememberOAuthIntent: Captured OAuth URL before redirect', [
                'oauth_url' => $fullUrl,
                'client_id' => $request->get('client_id'),
                'redirect_uri' => $request->get('redirect_uri')
            ]);
        }
        
        return $next($request);
    }
} 