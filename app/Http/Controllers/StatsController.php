<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Quest;
use App\Models\QuestStepCompletion;
use App\Models\QuestActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    /**
     * Retrieve and return system statistics.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSystemStats(): JsonResponse
    {
        $userCount = User::whereNotNull('wallet_address')->count();
        
        // Count finished steps
        $finishedStepsCount = DB::table('quest_step_completions')->count();

        $publishedQuestsCount = Quest::where('status', 'published')->count();
        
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
        
        $finishedQuestsCount = $uniqueQuestsCount + $dailyStreakCount + $universeCount;

        return response()->json([
            'users' => $userCount,
            'finished_steps' => $finishedStepsCount,
            'published_quests' => $publishedQuestsCount,
            'finished_quests' => $finishedQuestsCount,
        ]);
    }
} 