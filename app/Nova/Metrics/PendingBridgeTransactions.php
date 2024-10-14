<?php
namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\BridgeTransaction;

class PendingBridgeTransactions extends Value
{
    public function calculate(NovaRequest $request)
    {
        return $this->result(BridgeTransaction::where('status', 'pending')->count());
    }

    public function name()
    {
        return 'Pending Bridge Transactions';
    }
}
