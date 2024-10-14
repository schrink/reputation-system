<?php
namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\QuestUserCompletion;

class CompletedQuests extends Value
{
    public function calculate(NovaRequest $request)
    {
        return $this->result(QuestUserCompletion::where('completed', 1)->count());
    }

    public function name()
    {
        return 'Completed Quests';
    }
}
