<?php
namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\FaucetRequest;

class TotalFaucetRequests extends Value
{
    public function calculate(NovaRequest $request)
    {
        return $this->result(FaucetRequest::where('status', 'finished')->sum('amount'));
    }

    public function name()
    {
        return 'Total Faucet Requests';
    }
}
