<?php
namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\User;

class NewUsersLast30Days extends Value
{
    public function calculate(NovaRequest $request)
    {
        return $this->result(User::where('created_at', '>=', now()->subDays(30))->count());
    }

    public function name()
    {
        return 'New Users (Last 30 Days)';
    }
}
