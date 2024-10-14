<?php
namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\BridgeTransaction;

class TotalVolumeTransferred extends Value
{
    public function calculate(NovaRequest $request)
    {
        return $this->result(BridgeTransaction::sum('amount'));
    }

    public function name()
    {
        return 'Total Volume Transferred';
    }
}
