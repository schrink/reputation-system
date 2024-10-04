<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Elliptic\EC;
use Illuminate\Support\Str;
use kornrunner\Keccak;

class WalletLoginController extends Controller
{

    public function login(Request $request)
    {
        $address = $request->input('wallet_address');
        $signature = $request->input('signature');
        $message = $request->input('message');

        if ($this->verifySignature($message, $signature, $address)) {

            $request->validate([
                'wallet_address' => ['required', 'string', 'max:255', 'unique:users'],
            ]);

            $user = User::firstOrCreate(
                ['wallet_address' => $address],
                ['email' => null,
                    'name' => $address,
                    'password' => bcrypt(Str::random(16)),
                    'email_verified_at' => now(),
                ]
            );


            Auth::login($user);

            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false], 401);
    }

    private function verifySignature($message, $signature, $address)
    {

        $messageHash = Keccak::hash("\x19Ethereum Signed Message:\n" . strlen($message) . $message, 256);

        $signature = substr($signature, 2); // Ukloni "0x" prefiks
        $r = '0x' . substr($signature, 0, 64); // Prvih 64 karaktera za `r`
        $s = '0x' . substr($signature, 64, 64); // Sledećih 64 karaktera za `s`
        $v = hexdec(substr($signature, 128, 2)); // Poslednja 2 karaktera za `v`

        // MetaMask vraća `v` kao 27 ili 28, a elliptic očekuje 0 ili 1
        if ($v >= 27) {
            $v -= 27;
        }

        $ec = new EC('secp256k1');
        $pubKey = $ec->recoverPubKey($messageHash, ['r' => $r, 's' => $s], $v);

        // public key
        $recoveredAddress = '0x' . substr(Keccak::hash(substr(hex2bin($pubKey->encode('hex')), 1), 256), 24);

        return strtolower($recoveredAddress) === strtolower($address);
    }

}
