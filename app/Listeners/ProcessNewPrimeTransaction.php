<?php

namespace App\Listeners;

use App\Events\NewPrimeTransactionDetected;
use App\Jobs\SendNexusBridgeTransaction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class ProcessNewPrimeTransaction
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(NewPrimeTransactionDetected $event): void
    {
        Log::info('New Prime transaction detected', ['event' => $event]);
        SendNexusBridgeTransaction::dispatch($event->txHash);
    }
}
