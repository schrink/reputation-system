<?php

namespace App\Http\Controllers;


use Faker\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Elliptic\EC;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Jijunair\LaravelReferral\Models\Referral;
use kornrunner\Keccak;

class WalletLoginController extends Controller
{
    public function login(Request $request)
    {
        $address = $request->input('wallet_address');
        $signature = $request->input('signature');
        $message = $request->input('message');

        if ($this->verifySignature($message, $signature, $address)) {
            $user = User::where('wallet_address', $address)->first();

            if ($user) {
                // User already exists
                Auth::login($user);
                return response()->json(['success' => true, 'is_new_user' => false]);
            } else {
                // Prompt user to link existing account or create a new one
                return response()->json(['success' => true, 'is_new_user' => true]);
            }
        }

        return response()->json(['success' => false], 401);
    }

    public function linkAccount(Request $request)
    {
        $request->validate([
            'wallet_address' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $request->input('email'))->first();

        if ($user && Hash::check($request->input('password'), $user->password)) {
            $user->wallet_address = $request->input('wallet_address');
            $user->save();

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

        return response()->json(['exists' => $user !== null]);
    }

    public function createAccount(Request $request)
    {
        $request->validate([
            'wallet_address' => ['required', 'string', 'max:255'],
        ]);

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

        $referralCode = Cookie::get(config('referral.cookie_name'));
        if ($referralCode) {
            $referrer = Referral::userByReferralCode($referralCode);
            $user->createReferralAccount($referrer->id);
        }

        Auth::login($user);

        return response()->json(['success' => true]);
    }

    private function verifySignature($message, $signature, $address)
    {
        $messageHash = Keccak::hash("\x19Ethereum Signed Message:\n" . strlen($message) . $message, 256);

        $signature = substr($signature, 2); // Remove "0x" prefix
        $r = '0x' . substr($signature, 0, 64); // First 64 characters for `r`
        $s = '0x' . substr($signature, 64, 64); // Next 64 characters for `s`
        $v = hexdec(substr($signature, 128, 2)); // Last 2 characters for `v`

        // MetaMask returns `v` as 27 or 28, elliptic expects 0 or 1
        if ($v >= 27) {
            $v -= 27;
        }

        $ec = new EC('secp256k1');
        $pubKey = $ec->recoverPubKey($messageHash, ['r' => $r, 's' => $s], $v);

        $recoveredAddress = '0x' . substr(Keccak::hash(substr(hex2bin($pubKey->encode('hex')), 1), 256), 24);

        return strtolower($recoveredAddress) === strtolower($address);
    }
}
