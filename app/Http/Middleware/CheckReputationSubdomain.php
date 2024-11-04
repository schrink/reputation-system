<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckReputationSubdomain
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->getHost() === 'reputation.apexfusion.org') {
            // Apply Stagefront or specific logic
            return app('StageFront')->handle($request, $next);
        }

        return $next($request); // Proceed for other domains/subdomains
    }
}
