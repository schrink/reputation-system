<?php
namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\BridgeTransaction;

class TotalBridgeTransactions extends Value
{
    public function calculate(NovaRequest $request)
    {
        return $this->result(BridgeTransaction::count());
    }

    public function name()
    {
        return 'Total Bridge Transactions';
    }
}
