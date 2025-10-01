<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCrossOriginOpenerPolicy
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        
        // Set Cross-Origin-Opener-Policy to allow social login popups
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        
        // Also set Cross-Origin-Embedder-Policy for compatibility
        $response->headers->set('Cross-Origin-Embedder-Policy', 'unsafe-none');
        
        return $response;
    }
}
