<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RepRedirectIfCompleted
{
    public function handle($request, Closure $next)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('rep.index');
        }

        $siweData = session('siwe');
        $isNewSiweUser = $siweData && ($siweData['is_new_user'] ?? false);

        // Let social-only users pass this middleware, they have a different flow.
        if ($user->isSocialOnlyUser()) {
            Log::info('Detected social-only user - allowing access.');
            return $next($request);
        }

        // For non-social users, if they don't have a wallet and aren't a new SIWE user,
        // it's an invalid state, so log them out.
        if (is_null($user->getRawOriginal('wallet_address')) && !$isNewSiweUser) {
            Log::info('Logging out user with no wallet and no new SIWE session');
            Auth::logout();
            return redirect()->route('rep.index');
        }

        // If user hasn't completed their profile, redirect to the next required step
        if (empty($user->getRawOriginal('afns'))) {
            Log::info('User missing afns, redirecting to name-service');
            return redirect('/name-service');
        }

        $profileData = $user->getRawOriginal('profile');
        $profileArray = $profileData ? json_decode($profileData, true) : [];
        // Check if profile_address is empty OR is 'pending' (needs to complete identity generation)
        if (empty($profileArray['profile_address']) || $profileArray['profile_address'] === 'pending') {
            Log::info('User missing or pending profile_address, redirecting to generate-identity', [
                'user_id' => $user->id,
                'afns' => $user->afns ?? 'none',
                'wallet' => $user->wallet_address ?? 'none',
                'profile_address' => $profileArray['profile_address'] ?? 'NULL'
            ]);
            return redirect('/generate-identity');
        }

        if (empty(data_get($user, 'profile.preferredRole'))) {
            Log::info('User missing preferredRole, redirecting to select-role');
            return redirect('/select-role');
        }

        Log::info('User profile complete, allowing access');
        return $next($request);
    }
}
