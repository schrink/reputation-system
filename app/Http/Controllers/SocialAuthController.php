<?php

namespace App\Http\Controllers;

use AWS\CRT\Log;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Auth;

class SocialAuthController extends Controller
{
    public function redirectToProvider($provider)
    {
        return Socialite::driver($provider)->redirect();
    }

    public function handleProviderCallback($provider)
    {
        $socialUser = Socialite::driver($provider)->user();

        Log::log('info', 'Social User', ['user' => $socialUser]);

        $user = Auth::user();
        $socialAccount = SocialAccount::where('provider', $provider)
            ->where('provider_id', $socialUser->getId())
            ->first();

        if (!$socialAccount) {

            $user->socialAccounts()->create([
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'access_token' => $socialUser->token,
                'refresh_token' => $socialUser->refreshToken ?? null,
            ]);

        } else {
            $socialAccount->update([
                'access_token' => $socialUser->token,
                'refresh_token' => $socialUser->refreshToken ?? null,
            ]);
        }

        return redirect()->back();
    }
}
