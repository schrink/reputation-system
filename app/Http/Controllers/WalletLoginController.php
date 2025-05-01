<?php

namespace App\Http\Controllers;


use App\Models\RegistrationLink;
use App\Models\SocialAccount;
use Faker\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Elliptic\EC;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Jijunair\LaravelReferral\Models\Referral;
use kornrunner\Keccak;
use Illuminate\Support\Facades\Redirect;

class WalletLoginController extends Controller
{
    public function login(Request $request)
    {
        Log::info('Wallet login request', $request->all());
        $address = strtolower($request->input('address'));
        $signature = $request->input('signature');
        $message = $request->input('message');
        $intendedRedirect = $request->input('intended_redirect');

        if (Auth::check()) {
            if (strtolower(Auth::user()->wallet_address) !== $address) {
                SocialAccount::updateOrCreate([
                    'user_id' => Auth::id(),
                    'provider' => 'nexus',
                ], [
                    'provider_id' => $address,
                ]);

                if ($intendedRedirect) {
                    session(['post_login_redirect' => $intendedRedirect]);
                }
                
                $redirectUrl = session('post_login_redirect') ?? Redirect::intended(route('rep.dashboard'))->getTargetUrl();

                return response()->json(['status' => true, 'message' => 'Wallet linked', 'redirect_url' => $redirectUrl]);
            }
        }

        if ($this->verifySiweMessage($message, $signature)) {
            $secondary = SocialAccount::where('provider', 'nexus')->where('provider_id', $address)->first();

            if ($secondary) {
                $user = $secondary->user;
                Auth::login($user);
                $request->session()->regenerate();

                if ($intendedRedirect) {
                    session(['post_login_redirect' => $intendedRedirect]);
                }

                $redirectUrl = session('post_login_redirect') ?? Redirect::intended(route('rep.dashboard'))->getTargetUrl();
                Log::info('Secondary wallet login successful', ['user_id' => $user->id, 'redirect_to' => $redirectUrl]);
                return response()->json(['status' => true, 'is_new_user' => false, 'redirect_url' => $redirectUrl]);
            }

            $user = User::where('wallet_address', $address)->first();

            $isNewUser = !$user;
            $request->session()->put('siwe', [
                'address' => $address,
                'chainId' => 9070,
                'is_new_user' => $isNewUser,
            ]);

            if ($user) {
                Auth::login($user);
                $request->session()->regenerate();

                if ($intendedRedirect) {
                    session(['post_login_redirect' => $intendedRedirect]);
                }

                $redirectUrl = session('post_login_redirect') ?? Redirect::intended(route('rep.dashboard'))->getTargetUrl();
                Log::info('Primary wallet login successful', ['user_id' => $user->id, 'redirect_to' => $redirectUrl]);
                return response()->json(['status' => true, 'is_new_user' => false, 'redirect_url' => $redirectUrl]);
            } else {
                if ($intendedRedirect) {
                    session(['post_login_redirect' => $intendedRedirect]);
                }
                $redirectUrl = route('rep.dashboard');
                Log::info('New user detected', ['address' => $address, 'redirect_to' => $redirectUrl]);
                return response()->json(['status' => true, 'is_new_user' => true, 'redirect_url' => $redirectUrl]);
            }
        }

        Log::error('Invalid signature for wallet login', ['address' => $address]);
        return response()->json(['status' => false, 'error' => 'Invalid signature'], 401);
    }

    public function logoutSession(Request $request)
    {
        Auth::logout();
        $request->session()->forget('siwe');
        return response()->json(['status' => true]);
    }

    public function createAccountPage()
    {
        return Inertia::render('RepScore/CreateAccount');
    }

    public function verifySiweMessage($message, $signature)
    {
        $projectId = '8fc1d5803629addfa1302f5091d63b56'; // Ensure this is set in your .env file

        // Escape shell arguments to prevent injection
        $escapedMessage = escapeshellarg($message);
        $escapedSignature = escapeshellarg($signature);
        $escapedProjectId = escapeshellarg($projectId);

        // Command to execute the Node.js script
        $nodeScriptPath = base_path('node-scripts/mvpw-utilities/siweVerify.mjs');
        $command = "node {$nodeScriptPath} $escapedMessage $escapedSignature $escapedProjectId 2>&1";

        // Execute the command
        exec($command, $output, $returnVar);

        Log::info('SIWE verification output', ['output' => $output, 'returnVar' => $returnVar]);
        // Check the return value
        if ($returnVar === 0) {
            // Valid SIWE message
            return true;
        } else {
            // Invalid SIWE message
            return false;
        }
    }


    public function generateNonce()
    {
        $nonce = Str::random(32);
        Cache::put($nonce, true, now()->addMinutes(10)); // Cache the nonce for 10 minutes
        return response()->json(['nonce' => $nonce]);
    }

    public function getSession(Request $request)
    {
        //Log::info('Get session', $request->session()->all());
        if ($request->session()->has('siwe')) {
            return response()->json($request->session()->get('siwe'));
        }
        return response()->json(null, 401);
    }

    public function linkAccount(Request $request)
    {
        $request->validate([
            'wallet_address' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $ref = Cookie::get('re');
        if ($ref) {
            $link = RegistrationLink::where('token', $ref)->firstOrFail();

            if (!$link->isAvailable()) {
                abort(403, 'Registration link is no longer valid.');
            }
        }

        $user = User::where('email', $request->input('email'))->first();

        if ($user && Hash::check($request->input('password'), $user->password)) {
            $user->wallet_address = $request->input('wallet_address');
            $user->save();

            $ref = Cookie::get('re');
            if ($ref) {
                $link = RegistrationLink::where('token', $ref)->firstOrFail();
                $link->uses++;
                $link->save();
            }
            $referralCode = Cookie::get(config('referral.cookie_name'));
            if ($referralCode) {
                $referrer = Referral::userByReferralCode($referralCode);
                $user->createReferralAccount($referrer->id);
            }

            Auth::login($user);
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false], 401);
    }

    public function accountExists(Request $request)
    {
        $walletAddress = $request->query('walletAddress');

        $user = User::where('wallet_address', $walletAddress)->first();
        $re = Cookie::get('re');

        $reAllowed = RegistrationLink::where('token', $re)->first();

        return response()->json(['exists' => $user !== null, 'registrationAllowed' => true]);
    }

    public function createAccount(Request $request)
    {
        $request->validate([
            'wallet_address' => ['required', 'string', 'max:255'],
        ]);

        $ref = Cookie::get('re');
        if ($ref) {
            $link = RegistrationLink::where('token', $ref)->firstOrFail();

            if (!$link->isAvailable()) {
                return redirect()->route('login')->with('error', 'Registration link is no longer valid.');
            }
        }

        $walletAddress = $request->input('wallet_address');
        $faker = Factory::create();

        $faker->addProvider(new \App\Faker\FantasyNameProvider($faker));

        $user = User::create([
            'wallet_address' => $walletAddress,
            'name' => $faker->apexName(),
            'email' => null,
            'password' => bcrypt(Str::random(16)),
            'email_verified_at' => now(),

        ]);

        if ($ref) {
            $link->uses++;
            $link->save();
        }

        $referralCode = Cookie::get(config('referral.cookie_name'));
        if ($referralCode) {
            $referrer = Referral::userByReferralCode($referralCode);
            $user->createReferralAccount($referrer->id);
        } else {
            $user->createReferralAccount();
        }


        Auth::login($user);
        return response()->json(['success' => true]);
    }
}
