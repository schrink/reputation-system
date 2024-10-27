<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class IdentityController extends Controller
{
    public function generate()
    {
        $user = Auth::user();
        $nodeScriptPath = base_path('node-scripts/mvpw-utilities/utility.js');
        $bigintsJson = exec("node {$nodeScriptPath} generateBigints");
        $bigints = json_decode($bigintsJson, true);
        $ssk1 = $bigints['ssk1'];
        $ssk2 = $bigints['ssk2'];

        $poseidonHash = exec("node {$nodeScriptPath} generatePsk {$ssk1} {$ssk2}");
        $walletHash = exec("node {$nodeScriptPath} generateH0 {$user->wallet_address} {$poseidonHash}");

        // Assuming an IdentityService is available
        $merkleRootTree = app('App\Services\IdentityService')->getInitialMerkleRootTree($walletHash);

        return Inertia::render('RepScore/GenerateIdentity', [
            'title' => 'Generate Identity',
            'merkleRootTree' => $merkleRootTree,
            'h0' => $walletHash,
            'psk' => $poseidonHash,
            'ssk1' => $ssk1,
            'ssk2' => $ssk2,
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $user->update([
            'profile->profile_address' => $request->input('profile_address')
        ]);
        return redirect()->route('rep.selectRole')->with('success', 'Identity generated successfully.');
    }
}
