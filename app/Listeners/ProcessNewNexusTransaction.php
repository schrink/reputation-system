<?php

namespace App\Listeners;

use App\Events\NewNexusTransactionDetected;
use App\Jobs\SendPrimeBridgeTransaction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class ProcessNewNexusTransaction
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
    public function handle(NewNexusTransactionDetected $event): void
    {
        SendPrimeBridgeTransaction::dispatch($event->txHash);
    }
}
