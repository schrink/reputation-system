<?php

namespace App\Nova\Metrics;

use App\Models\QuestActivityLog;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class AverageScoreOfCitizenMasonSentinel extends Value
{
    public function calculate(NovaRequest $request)
    {
        $userId = $request->resourceId ?? null;

        // Identifikatori za Citizen, Mason i Sentinel kategorije
        $categories = [1, 2, 3];

        // Inicijalizujemo totalScore i brojanje kategorija
        $totalScore = 0;
        $categoryCount = 0;

        foreach ($categories as $categoryId) {
            // Izračunavamo ukupni score za datu kategoriju
            $categoryScore = QuestActivityLog::where('user_id', $userId)
                ->where('reputation_score_category_id', $categoryId)
                ->sum('weighted_score');

            // Ako je score za kategoriju 0, postavi ga na 1
            $totalScore += $categoryScore > 0 ? $categoryScore : 1;
            $categoryCount++;
        }

        // Prosek se izračunava deljenjem ukupnog score-a sa brojem kategorija
        $averageScore = $categoryCount > 0 ? $totalScore / $categoryCount : 0;

        return $this->result(number_format($averageScore, 8));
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
