<?php

namespace App\Nova\Metrics;

use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class TotalSentinelScore extends Value
{
    public function calculate(NovaRequest $request)
    {
        $userId = $request->resourceId ?? null;

        $activities = QuestActivity::where('reputation_score_category_id', 3)
            ->get();
        $totalScore = 0;
        $activityCount = $activities->count();

        foreach ($activities as $activity) {
            $latestLog = QuestActivityLog::where('user_id', $userId)
                ->where('activity_id', $activity->id)
                ->orderBy('created_at', 'desc')
                ->first();

            $totalScore += $latestLog ? $latestLog->weighted_score : 1;
        }

        $averageScore = $activityCount > 0 ? $totalScore / $activityCount : 1;

        return $this->result($averageScore);
    }

    public function ranges()
    {
        return [
            30 => '30 Days',
            60 => '60 Days',
            365 => '365 Days',
            'TODAY' => 'Today',
            'YESTERDAY' => 'Yesterday',
            'MTD' => 'Month To Date',
            'QTD' => 'Quarter To Date',
            'YTD' => 'Year To Date',
        ];
    }

    public function name()
    {
        return 'Sentinel';
    }
}
