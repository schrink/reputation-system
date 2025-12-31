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

        // Special case for social users: they can complete onboarding without profile_address
        $isSocialUser = $user->isSocialOnlyUser();
        
        if ($isSocialUser) {
            // For social users, completion is: preferredRole only (no afns or profile_address needed)
            if (!empty($user->profile['preferredRole'])) {
                return redirect('/dashboard');
            }
            
            // Social users can go directly to role selection
            if (!$request->is('select-role') && !$request->is('select-role/*')) {
                return redirect('/select-role');
            }
            // Allow access to /select-role for social users
            return $next($request);
        } else {
            // For wallet users: afns + profile_address (not 'pending') + preferredRole
            $profileData = $user->getRawOriginal('profile');
            $profileArray = $profileData ? json_decode($profileData, true) : [];
            $hasValidProfileAddress = !empty($profileArray['profile_address']) && $profileArray['profile_address'] !== 'pending';
            
            // EXCEPTION: Allow testnet users to access /generate-identity for mainnet migration
            $isTestnetUser = ($user->identity_network ?? 'testnet') !== 'mainnet';
            if ($isTestnetUser && ($request->is('generate-identity') || $request->is('generate-identity/*'))) {
                // Allow testnet users to regenerate identity on mainnet
                return $next($request);
            }
            
            if (!empty($user->getRawOriginal('afns')) && $hasValidProfileAddress && !empty($user->profile['preferredRole'])) {
                return redirect('/dashboard');
            }
        }

        // Enforce sequential access to steps for wallet users
        if (empty($user->getRawOriginal('afns'))) {
            if (!$request->is('name-service') && !$request->is('name-service/*')) {
                return redirect('/name-service');
            }
            // Allow access to /name-service
        } else {
            $profileData = $user->getRawOriginal('profile');
            $profileArray = $profileData ? json_decode($profileData, true) : [];
            // Check if profile_address is empty OR is 'pending' (needs to complete identity generation)
            $needsIdentityGeneration = empty($profileArray['profile_address']) || $profileArray['profile_address'] === 'pending';
            if ($needsIdentityGeneration) {
                // Only wallet users need to go through generate-identity
                if (!$request->is('generate-identity') && !$request->is('generate-identity/*')) {
                    return redirect('/generate-identity');
                }
                // Allow access to /generate-identity
                if ($request->is('name-service') || $request->is('name-service/*')) {
                    // Prevent access to /name-service if afns is set
                    return redirect('/generate-identity');
                }
            } else if (empty($user->profile['preferredRole'])) {
                if (!$request->is('select-role') && !$request->is('select-role/*')) {
                    return redirect('/select-role');
                }
                // Allow access to /select-role
                if ($request->is('name-service') || $request->is('name-service/*') || 
                    ($request->is('generate-identity') || $request->is('generate-identity/*'))) {
                    // Prevent access to previous steps
                    return redirect('/select-role');
                }
            } else {
                // All steps completed
                // EXCEPTION: Allow testnet users to access /generate-identity for mainnet migration
                $isTestnetUser = ($user->identity_network ?? 'testnet') !== 'mainnet';
                if ($isTestnetUser && ($request->is('generate-identity') || $request->is('generate-identity/*'))) {
                    // Allow testnet users to regenerate identity on mainnet
                    return $next($request);
                }
                
                // Prevent access to other onboarding routes
                $onboardingRoutes = ['name-service', 'name-service/*', 'select-role', 'select-role/*', 'generate-identity', 'generate-identity/*'];
                
                foreach ($onboardingRoutes as $route) {
                    if ($request->is($route)) {
                        return redirect('/dashboard');
                    }
                }
            }
        }

        return $next($request);
    }
}
