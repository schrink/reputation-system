<?php
namespace App\Nova\Metrics;

use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Models\QuestActivityLog;

class CompletedQuests extends Value
{
    public function calculate(NovaRequest $request)
    {
        // Count completed quests using same logic as ProfileController:
        // Unique quest_id + Daily Streak (1 if any) + Universe count
        $uniqueQuestsCount = QuestActivityLog::whereNull('revoked_at')
            ->whereNotNull('quest_id')
            ->distinct('quest_id')
            ->count('quest_id');
        
        $dailyStreakCount = QuestActivityLog::where('source', 'streak_milestone')
            ->whereNull('revoked_at')
            ->exists() ? 1 : 0;
        
        $universeCount = QuestActivityLog::where('source', 'universe')
            ->whereNull('revoked_at')
            ->count();
        
        return $this->result($uniqueQuestsCount + $dailyStreakCount + $universeCount);
    }

    public function name()
    {
        return 'Completed Quests';
    }
}
