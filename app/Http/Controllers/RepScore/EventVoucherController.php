<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\EventVoucherSubscriber;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EventVoucherController extends Controller
{
    public function index()
    {
        return Inertia::render('RepScore/EventVoucherPage');
    }

    /**
     * Store a new email subscriber.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeEmail(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|unique:event_voucher_subscribers,email',
        ]);

        EventVoucherSubscriber::create($validated);

        return response()->json(['message' => 'Email saved successfully!'], 201);
    }
}