<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessDelegationRequest;
use App\Jobs\ProcessFaucetRequest;
use App\Models\DelegationRequest;
use App\Models\FaucetRequest;
use Illuminate\Http\Request;

class FaucetController extends Controller
{
    public function requestTokens(Request $request)
    {
        $request->validate([
            'address' => 'required|string|min:103|max:103',
        ]);


        $faucetRequest = FaucetRequest::create([
            'address' => $request->input('address'),
            'user_id' => auth()->check() ? auth()->id() : 0,
            'amount' => 100 * 1000000, // 100 ADA
        ]);

        ProcessFaucetRequest::dispatch($faucetRequest);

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
