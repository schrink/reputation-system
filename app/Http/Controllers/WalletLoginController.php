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
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;

class WalletLoginController extends Controller
{
    /**
     * Stores a URL for post-login redirection, prioritizing it for the session.
     * This must be called *before* Auth::login() to survive session regeneration.
     */
    private function handleIntendedRedirect(?string $intendedRedirect): void
    {
        if ($intendedRedirect) {
            // Use Laravel's built-in 'intended' URL system.
            session(['url.intended' => $intendedRedirect]);
            Log::info('Intended redirect URL stored in session.', ['url' => $intendedRedirect]);
        }
    }

    /**
     * Returns the final redirect URL, prioritizing the 'intended' URL.
     * Falls back to the dashboard if no intended URL is set.
     */
    private function getFinalRedirectUrl(): string
    {
        // Redirect::intended() automatically uses session('url.intended') if it exists.
        return redirect()->intended(route('rep.dashboard'))->getTargetUrl();
    }
    
    public function login(Request $request)
    {
        Log::info('Wallet login request', $request->all());
        $address = strtolower($request->input('address'));
        $signature = $request->input('signature');
        $message = $request->input('message');
        $intendedRedirect = $request->input('intended_redirect');

        // Capture client timezone diagnostics into session for streak logging
        if ($request->has('client_tz_offset_minutes')) {
            $request->session()->put('client_tz_offset_minutes', (int)$request->input('client_tz_offset_minutes'));
        }
        if ($request->has('client_local_date')) {
            $request->session()->put('client_local_date', $request->input('client_local_date'));
        }

        // Handle intended redirect BEFORE any login action.
        $this->handleIntendedRedirect($intendedRedirect);
        
        if (Auth::check()) {
            if (strtolower(Auth::user()->wallet_address) !== $address) {
                SocialAccount::updateOrCreate([
                    'user_id' => Auth::id(),
                    'provider' => 'nexus',
                ], [
                    'provider_id' => $address,
                ]);

                return response()->json(['status' => true, 'message' => 'Wallet linked', 'redirect_url' => $this->getFinalRedirectUrl()]);
            }
        }

        if ($this->verifySiweMessage($message, $signature)) {
            $secondary = SocialAccount::where('provider', 'nexus')->where('provider_id', $address)->first();

            if ($secondary) {
                $user = $secondary->user;
                if ($user && $user->isBanned()) {
                    return response()->json(['status' => true, 'is_new_user' => false, 'redirect_url' => route('rep.banned')]);
                }
                Auth::login($user);
                $request->session()->regenerate();

                $redirectUrl = $this->getFinalRedirectUrl();
                Log::info('Secondary wallet login successful', ['user_id' => $user->id, 'redirect_to' => $redirectUrl]);
                return response()->json(['status' => true, 'is_new_user' => false, 'redirect_url' => $redirectUrl]);
            }

            $user = User::where('wallet_address', $address)->first();
            $isNewUser = !$user;
            
            // Set SIWE session for both existing and new users
            $request->session()->put('siwe', [
                'address' => $address,
                'chainId' => 9070,
                'is_new_user' => $isNewUser,
            ]);

            if ($user) {
                if ($user->isBanned()) {
                    return response()->json(['status' => true, 'is_new_user' => false, 'redirect_url' => route('rep.banned')]);
                }
                Auth::login($user);
                $request->session()->regenerate();

                $redirectUrl = $this->getFinalRedirectUrl();
                Log::info('Primary wallet login successful', ['user_id' => $user->id, 'redirect_to' => $redirectUrl]);
                return response()->json(['status' => true, 'is_new_user' => false, 'redirect_url' => $redirectUrl]);
            } else {
                // New SIWE user - redirect to create account page
                // The intended redirect is already stored in the session and will be picked up after account creation.
                $redirectUrl = '/login/create-account';
                Log::info('New SIWE user detected', ['address' => $address, 'redirect_to' => $redirectUrl]);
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

    /**
     * Handle social login (from AppKit Universal Wallet)
     */
    public function socialLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'social_provider' => 'required|string',
            'universal_wallet_address' => 'required|string',
            'auth_method' => 'required|string', // 'social' or 'email'
            'intended_redirect' => 'nullable|string', // OAuth redirect URL
            'client_tz_offset_minutes' => 'nullable|integer',
            'client_local_date' => 'nullable|date',
        ]);

        $email = $request->input('email');
        $provider = $request->input('social_provider');
        $universalWallet = $request->input('universal_wallet_address');
        $authMethod = $request->input('auth_method');
        $intendedRedirect = $request->input('intended_redirect');

        Log::info('Social login request received', [
            'email' => $email,
            'provider' => $provider,
            'auth_method' => $authMethod,
            'intended_redirect' => $intendedRedirect,
            'has_intended_redirect' => !empty($intendedRedirect)
        ]);

        // Capture client timezone diagnostics into session for streak logging
        if ($request->has('client_tz_offset_minutes')) {
            $request->session()->put('client_tz_offset_minutes', (int)$request->input('client_tz_offset_minutes'));
        }
        if ($request->has('client_local_date')) {
            $request->session()->put('client_local_date', $request->input('client_local_date'));
        }
        
        // Handle intended redirect BEFORE any login action.
        $this->handleIntendedRedirect($intendedRedirect);
        
        // Check if there's an OAuth authorization URL in session (for social login OAuth flow)
        // Only do this if no intended redirect was already provided
        if (!$intendedRedirect) {
            $sessionIntendedUrl = session('url.intended');
            if ($sessionIntendedUrl && strpos($sessionIntendedUrl, '/oauth/authorize') !== false) {
                Log::info('Found OAuth authorization URL in session', ['url' => $sessionIntendedUrl]);
                // Clear the session value and use it as intended redirect
                session()->forget('url.intended');
                $intendedRedirect = $sessionIntendedUrl;
            }
        }
        
        // First check if user already exists with this universal wallet address
        $existingSocialAccount = SocialAccount::where('provider', 'universal_wallet')
            ->where('provider_id', $universalWallet)
            ->first();
            
        if ($existingSocialAccount) {
            $user = $existingSocialAccount->user;
            Log::info('Existing social user found by universal wallet', ['user_id' => $user->id]);
            
            Auth::login($user);
            
            // If there's an intended redirect (OAuth), use it
            if ($intendedRedirect) {
                Log::info('Social login with intended redirect', ['user_id' => $user->id, 'redirect_to' => $intendedRedirect]);
                return response()->json(['status' => true, 'redirect_url' => $intendedRedirect]);
            }
            
            // For social users, redirect based on their wallet status
            if ($user->wallet_address) {
                // Social user with wallet - redirect to dashboard
                return response()->json(['status' => true, 'redirect_url' => $this->getFinalRedirectUrl()]);
            } else {
                // Social user without wallet - redirect to social onboarding
                return response()->json(['status' => true, 'redirect_url' => '/social-onboarding']);
            }
        }

        // Check if user already exists with this email (secondary check)
        $user = User::where('email', $email)->first();

        if ($user) {
            // Existing user - just link Universal Wallet
            SocialAccount::updateOrCreate([
                'user_id' => $user->id,
                'provider' => 'universal_wallet',
            ], [
                'provider_id' => $universalWallet,
                'metadata' => [
                    'auth_method' => $authMethod,
                    'social_provider' => $provider
                ]
            ]);
            if ($user->isBanned()) {
                return response()->json(['status' => true, 'redirect_url' => route('rep.banned')]);
            }
            Auth::login($user);
            
            // If there's an intended redirect (OAuth), use it
            if ($intendedRedirect) {
                Log::info('Social login with intended redirect (email user)', ['user_id' => $user->id, 'redirect_to' => $intendedRedirect]);
                return response()->json(['status' => true, 'redirect_url' => $intendedRedirect]);
            }
            
            // For social users, redirect based on their wallet status
            if ($user->wallet_address) {
                // User has connected wallet - use normal onboarding flow
                if ($this->isOnboardingComplete($user)) {
                    return response()->json(['status' => true, 'redirect_url' => route('rep.dashboard')]);
                } else {
                    return response()->json(['status' => true, 'redirect_url' => '/name-service']);
                }
            } else {
                // Social-only user - check if role is selected
                if (empty($user->profile['preferredRole'])) {
                    return response()->json(['status' => true, 'redirect_url' => '/select-role']);
                } else {
                    return response()->json(['status' => true, 'redirect_url' => route('rep.dashboard')]);
                }
            }
        }

        // New user - create temporary/incomplete account
        $faker = Factory::create();
        $faker->addProvider(new \App\Faker\FantasyNameProvider($faker));

        $user = User::create([
            'wallet_address' => null, // No wallet_address yet
            'email' => $email,
            'name' => $faker->apexName(),
            'password' => bcrypt(Str::random(16)),
            'email_verified_at' => now(),
            'profile' => [
                'auth_method' => $authMethod,
                'social_provider' => $provider,
                'onboarding_status' => 'social_limited'  // Set to limited directly
            ]
        ]);

        // Link Universal Wallet
        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'universal_wallet',
            'provider_id' => $universalWallet,
            'metadata' => [
                'auth_method' => $authMethod,
                'social_provider' => $provider
            ]
        ]);

        if ($user->isBanned()) {
            return response()->json(['status' => true, 'is_new_user' => true, 'redirect_url' => route('rep.banned')]);
        }
        Auth::login($user);
        
        // If there's an intended redirect (OAuth), use it
        if ($intendedRedirect) {
            Log::info('Social login with intended redirect (new user)', ['user_id' => $user->id, 'redirect_to' => $intendedRedirect]);
            return response()->json(['status' => true, 'is_new_user' => true, 'redirect_url' => $intendedRedirect]);
        }
        
        return response()->json([
            'status' => true, 
            'is_new_user' => true, 
            'redirect_url' => '/select-role'  // Direct redirect to role selection
        ]);
    }

    /**
     * Social onboarding page for new social users
     */
    public function socialOnboardingPage()
    {
        $user = Auth::user();
        
        if (!$user || $user->wallet_address) {
            return redirect('/dashboard');
        }

        return Inertia::render('RepScore/SocialOnboarding');
    }

    /**
     * Link wallet to existing social account
     */
    public function linkWalletToSocial(Request $request)
    {
        $request->validate([
            'address' => [
                'required',
                'string',
                Rule::unique('users', 'wallet_address')->ignore(Auth::id()),
            ],
            'signature' => 'required|string',
            'message' => 'required|string',
        ]);

        $address = strtolower($request->input('address'));
        $signature = $request->input('signature');
        $message = $request->input('message');

        if (!$this->verifySiweMessage($message, $signature)) {
            return response()->json(['success' => false, 'error' => 'Invalid signature'], 401);
        }

        $user = Auth::user();

        // Check if wallet already exists
        if (User::where('wallet_address', $address)->where('id', '!=', $user->id)->exists()) {
            return response()->json(['success' => false, 'error' => 'Wallet already used by another account'], 409);
        }

        // Link wallet with social account
        $user->wallet_address = $address;
        $user->profile = array_merge($user->profile ?? [], [
            'onboarding_status' => 'wallet_linked'
        ]);
        $user->save();

        // Synchronize local scores with MVP API
        try {
            Artisan::call('reputation:quests-sync-social-scores', ['userId' => $user->id]);
            // Log::info('Triggered score synchronization for user', ['user_id' => $user->id]);
        } catch (\Exception $e) {
            Log::error('Failed to trigger score synchronization', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }

        return response()->json([
            'success' => true,
            'redirect_url' => '/name-service'
        ]);
    }

    /**
     * Update social user status
     */
    public function updateSocialStatus(Request $request)
    {
        $request->validate([
            'status' => 'required|string|in:social_limited,social_temporary'
        ]);

        $user = Auth::user();
        
        if (!$user || $user->wallet_address) {
            return response()->json(['success' => false, 'error' => 'Invalid user'], 400);
        }

        $user->profile = array_merge($user->profile ?? [], [
            'onboarding_status' => $request->status
        ]);
        $user->save();

        return response()->json(['success' => true]);
    }

    private function isOnboardingComplete($user)
    {
        return !empty($user->afns) && 
               !empty($user->profile['profile_address']) && 
               !empty($user->profile['preferredRole']);
    }
}
