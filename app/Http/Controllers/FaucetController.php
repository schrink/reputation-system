<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessDelegationRequest;
use App\Jobs\ProcessFaucetRequest;
use App\Models\DelegationRequest;
use App\Models\FaucetRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FaucetController extends Controller
{
    public function requestTokens(Request $request)
    {
        $request->validate([
            'address' => 'required|string',
        ]);


        $faucetRequest = FaucetRequest::create([
            'address' => $request->input('address'),
            'user_id' => auth()->check() ? auth()->id() : 0,
            'amount' => 100 * 1000000, // 100 ADA
        ]);

        Log::info('Faucet request submitted', ['request' => $faucetRequest]);
        ProcessFaucetRequest::dispatch($faucetRequest, auth()->check() ? auth()->id() : 0);

        return back()->with('status', 'Request submitted successfully!');
    }

     public function delegate(Request $request)
    {
        $request->validate([
            'pool_id' => 'required|string',
        ]);

        $delegationRequest = DelegationRequest::create([
            'user_id' => auth()->id(),
            'pool_id' => $request->input('pool_id'),
            'amount' => 5 * 1000000, // 5 ADA for delegation
        ]);

        ProcessDelegationRequest::dispatch($delegationRequest);

        return back()->with('status', 'Delegation request submitted successfully!');
    }

}
