<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessDelegationRequest;
use App\Jobs\ProcessFaucetRequest;
use App\Jobs\ProcessNexusFaucetRequest;
use App\Jobs\ProcessTurboNexusTransaction;
use App\Jobs\ProcessVectorFaucetRequest;
use App\Models\DelegationRequest;
use App\Models\FaucetRequest;
use App\Services\CardanoService;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FaucetController extends Controller
{
    protected CardanoService $cardanoService;

    public function __construct(CardanoService $cardanoService)
    {
        $this->cardanoService = $cardanoService;
    }

    private function processRequestTokens($address, $isApi = false)
    {
        $isBlocked = DB::table('blocked_ips')->where('ip', request()->ip())->exists();
        if ($isBlocked && !$isApi) {
            $error = 'Some error occurred. Please try again later.';
            return $isApi ? response()->json(['error' => $error]) : back()->with('error', $error);
        }
        // Check if it's an Apex Prime testnet address
        if (substr($address, 0, 9) === 'addr_test') {
            $network = 'prime';
        } // Check if it's a Vector address
        elseif (substr($address, 0, 11) === 'vector_test') {
            $network = 'vector';
        } // Check if it's an EVM-compatible Nexus address (0x...)
        elseif (substr($address, 0, 2) === '0x') {
            $network = 'nexus';
        } else {
            $error = 'Invalid address format. Please enter a valid Apex Prime, Vector, or Nexus address!';
            return $isApi ? response()->json(['error' => $error]) : back()->with('error', $error);
        }

        $client = new Client();

        if ($network == 'prime') {
            try {
                $client->get('http://localhost:3033/addresses/' . $address);
            } catch (RequestException $e) {
                if ($e->getResponse()->getStatusCode() == 400) {
                    $error = 'Invalid address for this network or malformed address format.';
                    return $isApi ? response()->json(['error' => $error]) : back()->with('error', $error);
                }
            }
        }

        if (!auth()->check()) {
            $ipAddress = request()->ip();
            $lastFaucetRequest = FaucetRequest::where(function ($query) use ($address, $ipAddress) {
                $query->where('address', $address)
                    ->orWhere('ip', $ipAddress);
            })
                ->where('created_at', '>', now()->subDay())
                ->first();

            if ($lastFaucetRequest && !$isApi) {
                $error = 'Unregistered users can only make a faucet request once every 24 hours!';
                return $isApi ? response()->json(['error' => $error]) : back()->with('error', $error);
            }
        }

        if (auth()->check()) {
            $requestsToday = FaucetRequest::where('user_id', auth()->id())
                ->whereDate('created_at', '>', now()->subDay())
                ->count();

            if (!auth()->user()->hasRole('admin') && !auth()->user()->isSuperAdmin() && !$isApi) {
                if ($requestsToday >= 5) {
                    $error = 'Registered users can only make 5 faucet requests every 24 hours!';
                    return $isApi ? response()->json(['error' => $error]) : back()->with('error', $error);
                }
            }
        }

        // Create FaucetRequest entry in DB
        $faucetRequest = FaucetRequest::create([
            'address' => $address,
            'user_id' => auth()->check() ? auth()->id() : 0,
            'amount' => 100 * 1000000, // 10 APEX
            'ip' => request()->ip(),
        ]);


        Log::info('Faucet request submitted', ['request' => $faucetRequest, 'ip' => request()->ip()]);

        // Dispatch appropriate job based on address network
        if ($network === 'prime') {
            ProcessFaucetRequest::dispatch($faucetRequest)->onQueue('faucet');
        } elseif ($network === 'vector') {
            ProcessVectorFaucetRequest::dispatch($faucetRequest)->onQueue('faucet_slow');
        } elseif ($network === 'nexus') {
            ProcessTurboNexusTransaction::dispatch($faucetRequest)->onQueue('faucet_nexus');
        }

        $status = 'Request submitted successfully! Transaction takes some time to complete. Please check your wallet.';
        return $isApi ? response()->json(['status' => $status]) : back()->with('status', $status);
    }

    public function requestTokens(Request $request)
    {
        $request->validate([
            'address' => 'required|string',
        ]);


//        $status = 'Request done! Transaction takes some time to complete. Please check your wallet.';
//        if (request()->ip() == '113.176.83.69') {
//            return back()->with('status', $status);
//        }
//        Log::info('Faucet request submitted 1');
        return $this->processRequestTokens($request->input('address'), false);
    }

    public function requestTokensApi(Request $request)
    {
        $request->validate([
            'address' => 'required|string',
            'token' => 'required|string'
        ]);

        if ($request->input('token') !== env('FAUCET_API_TOKEN')) {
            return response()->json(['error' => 'Invalid API token!'], 401);
        }

        Log::info('Faucet request submitted 2');
        return $this->processRequestTokens($request->input('address'), true, false);
    }

    public function requestNexusTokensApi(Request $request)
    {

        $request->validate([
            'address' => 'required|string',
            'token' => 'required|string'
        ]);

        if ($request->input('token') !== env('FAUCET_API_TOKEN')) {
            return response()->json(['error' => 'Invalid API token!'], 401);
        }

        Log::info('Faucet request submitted 3');
        return $this->processRequestTokens($request->input('address'), true, true);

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

        $poolId = $request->input('pool_id');

        if (!$this->cardanoService->isPoolRegistered($poolId)) {
            return back()->with('error', 'The pool is not registered. Please make sure you are providing a valid pool ID.');
        }

        if (!auth()->user()->hasRole('admin') && !auth()->user()->isSuperAdmin()) {
            if (DelegationRequest::where('pool_id', $request->input('pool_id'))->exists() && $this->cardanoService->hasPoolReceivedDelegations($poolId)) {
                // If it has, abort the operation and return a flash message
                return back()->with('error', 'This pool has already received a delegation!');
            }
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
