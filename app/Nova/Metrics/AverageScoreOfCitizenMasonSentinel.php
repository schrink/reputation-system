<?php

namespace App\Nova\Metrics;

use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class AverageScoreOfCitizenMasonSentinel extends Value
{
    public function calculate(NovaRequest $request)
    {
        $userId = $request->resourceId ?? null;

        // Identifiers for Citizen, Mason, and Sentinel categories
        $categories = [1, 2, 3];

        // Initialize totalScore and category count
        $totalScore = 0;
        $categoryCount = 0;

        foreach ($categories as $categoryId) {
            $activities = QuestActivity::where('reputation_score_category_id', $categoryId)->get();
            $categoryTotalScore = 0;
            $activityCount = $activities->count();

            foreach ($activities as $activity) {
                $latestLog = QuestActivityLog::where('user_id', $userId)
                    ->where('activity_id', $activity->id)
                    ->orderBy('created_at', 'desc')
                    ->first();

                $categoryTotalScore += $latestLog ? $latestLog->weighted_score : 1;
            }

            $categoryAverageScore = $activityCount > 0 ? $categoryTotalScore / $activityCount : 1;
            $totalScore += $categoryAverageScore;
            $categoryCount++;
        }

        // Calculate the overall average score by dividing the total score by the number of categories
        $overallAverageScore = $categoryCount > 0 ? $totalScore / $categoryCount : 0;

        return $this->result(number_format($overallAverageScore, 8));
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
        return 'Total Score';
    }
}
