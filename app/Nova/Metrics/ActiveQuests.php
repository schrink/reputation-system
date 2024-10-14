<?php
namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\Quest;

class ActiveQuests extends Value
{
    public function calculate(NovaRequest $request)
    {
        return $this->result(Quest::where('expiry_date', '>=', now())->count());
    }

    public function name()
    {
        return 'Active Quests';
    }
}
