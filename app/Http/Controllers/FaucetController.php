<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessDelegationRequest;
use App\Jobs\ProcessFaucetRequest;
use App\Models\DelegationRequest;
use App\Models\FaucetRequest;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FaucetController extends Controller
{
    public function requestTokens(Request $request)
    {
        $request->validate([
            'address' => 'required|string',
        ]);


        if (substr($request->input('address'), 0, 9) != 'addr_test') {
            return back()->with('error', 'This is not a valid Apex Prime testnet address. Please enter a valid address!');
        }

        $client = new Client();

        try {
            $response = $client->get('http://localhost:3033/addresses/' . $request->input('address'));
        } catch (RequestException $e) {
            if ($e->getResponse()->getStatusCode() == 400) {
                return back()->with('error', 'Invalid address for this network or malformed address format.');
            }
        }

        // If the user is not authenticated
        if (!auth()->check()) {
            // Get the last faucet request from this user
            $lastFaucetRequest = FaucetRequest::where('address', $request->input('address'))
                ->whereDate('created_at', '>', now()->subDay())
                ->first();

            // If the last faucet request was made less than 24 hours ago
            if ($lastFaucetRequest) {
                // Return a flash error message
                return back()->with('error', 'Unregistered users can only make a faucet request once every 24 hours!');
            }
        }

        $faucetRequest = FaucetRequest::create([
            'address' => $request->input('address'),
            'user_id' => auth()->check() ? auth()->id() : 0,
            'amount' => 100 * 1000000, // 100 ADA
        ]);

        Log::info('Faucet request submitted', ['request' => $faucetRequest]);
        ProcessFaucetRequest::dispatch($faucetRequest, auth()->check() ? auth()->id() : 0);

        return back()->with('status', 'Request submitted successfully! Transaction takes couple of minutes to complete.');
    }

    public function delegate(Request $request)
    {

        if (!auth()->check()) {
            return back()->with('error', 'You must be logged in to delegate!');
        }


        $request->validate([
            'pool_id' => 'required|string',
            'delegation_amount' => 'required|in:1000000,2000000,200000',
        ]);


        // Check if the pool_id has already received a delegation
        if (DelegationRequest::where('pool_id', $request->input('pool_id'))->exists()) {
            // If it has, abort the operation and return a flash message
            return back()->with('error', 'This pool has already received a delegation!');
        }

        $delegationRequest = DelegationRequest::create([
            'user_id' => auth()->id(),
            'pool_id' => $request->input('pool_id'),
            'amount' => $request->input('delegation_amount') * 1000000, // 5 ADA for delegation
        ]);

        ProcessDelegationRequest::dispatch($delegationRequest);

        return back()->with('status', 'Delegation request submitted successfully! Transaction takes couple of minutes to complete.');
    }

}
