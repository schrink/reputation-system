<?php
namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\QuestActivityLog;

class CompletedQuests extends Value
{
    public function calculate(NovaRequest $request)
    {
        // Count unique completed quests using QuestActivityLog (same as ProfileController)
        // This ensures we count unique quests, not completion records
        return $this->result(
            QuestActivityLog::whereNull('revoked_at')
                ->whereNotNull('quest_id')
                ->distinct('quest_id')
                ->count('quest_id')
        );
    }

    public function name()
    {
        return 'Completed Quests';
    }
}
