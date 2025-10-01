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
        
        // Count unique completed quests using QuestActivityLog (same as ProfileController)
        // This ensures we count unique quests, not completion records
        $finishedQuestsCount = QuestActivityLog::whereNull('revoked_at')
            ->whereNotNull('quest_id')
            ->distinct('quest_id')
            ->count('quest_id');

        return response()->json([
            'users' => $userCount,
            'finished_steps' => $finishedStepsCount,
            'published_quests' => $publishedQuestsCount,
            'finished_quests' => $finishedQuestsCount,
        ]);
    }
} 