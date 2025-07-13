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
            
            // Use Laravel's intended URL mechanism (survives session regeneration)
            session(['url.intended' => $fullUrl]);
            
            Log::info('RememberOAuthIntent: Captured OAuth URL using intended mechanism', [
                'oauth_url' => $fullUrl,
                'client_id' => $request->get('client_id'),
                'redirect_uri' => $request->get('redirect_uri')
            ]);
        }
        
        return $next($request);
    }
} 