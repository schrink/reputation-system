<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;

class AFNSController extends Controller
{
    public function index()
    {
        if (!Auth::user()->wallet_address) {
            Auth::logout();
            return redirect()->route('rep.index');
        }

        return Inertia::render('RepScore/Afns', [
            'title' => 'Register Name Service',
        ]);
    }

    public function checkNameAvailability(Request $request)
    {
        $name = $request->input('name');

        $user = Auth::user();

        try {
            $response = Http::get(config('services.afns.base_url') . '/domains/' . $name);
            $isAvailable = $response->json('data.error') === 'domain_not_found';

            $domainData = $response->json('data');

            Log::info('Checking domain availability', [
                'name' => $name,
                'is_available' => $response,
            ]);

            if ($response->successful() && isset($domainData['domainOwner']) && $domainData['domainOwner'] === $user->wallet_address) {
                // Domain is already registered to the user's wallet address
                $user->afns = $name;
                $user->save();

                return response()->json([
                    'available' => 'already_registered',
                ]);
            }

            return response()->json([
                'available' => $isAvailable,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'available' => false,
                'error' => $e->getMessage(),
                'message' => 'An error occurred while checking the domain availability.',
            ], 500);
        }
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:8|max:16|alpha_dash',
        ]);

        $domainName = $request->input('name');
        $user = Auth::user();

        Log::info('Attempting to register domain', [
            'user_id' => $user->id,
            'domain_name' => $domainName,
        ]);

        $response = Http::post(config('services.afns.base_url') . '/domains', [
            'domainName' => $domainName,
            'initValues' => [
                [
                    'key' => 'OPERATIONAL',
                    'value' => $user->wallet_address,
                    'valueType' => 'EVM_ADDRESS',
                ],
            ],
        ]);

        if ($response->successful()) {
            $user->afns = $domainName;
            $user->save();

            Log::info('Domain registered successfully', [
                'user_id' => $user->id,
                'domain_name' => $domainName,
            ]);

            return redirect()->route('rep.generateIdentity')->with('success', 'Domain registered successfully.');
        }

        Log::error('Failed to register domain', [
            'user_id' => $user->id,
            'domain_name' => $domainName,
            'response' => $response->body(),
        ]);

        return back()->withErrors(['error' => 'Failed to register domain. Please try again later.']);
    }
}

