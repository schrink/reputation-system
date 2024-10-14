<?php
namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\User;

class TotalRegisteredUsers extends Value
{
    public function calculate(NovaRequest $request)
    {
        return $this->result(User::count());
    }

    public function name()
    {
        return 'Total Registered Users';
    }
}
