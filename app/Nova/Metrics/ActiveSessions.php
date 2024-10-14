<?php
namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\Session;

class ActiveSessions extends Value
{
    public function calculate(NovaRequest $request)
    {
        return $this->result(Session::count());
    }

    public function name()
    {
        return 'Active Sessions';
    }
}
