<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class UserController extends Controller
{
    public function updateTestnetTicker(Request $request)
    {
        $request->validate([
            'testnet_ticker' => 'nullable|string|max:255',
        ]);

        $user = Auth::user();
        $user->testnet_ticker = $request->testnet_ticker;
        $user->save();

        return redirect()->back()->with('success', 'Testnet ticker updated successfully.');
    }
}
