<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Quest;
use App\Models\QuestStepCompletion; // Please verify this model name and path
use App\Models\QuestUserCompletion; // Please verify this model name and path
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB; // Included if more complex queries or aggregates are needed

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
        
        // Assuming 'quest_step_completions' is the table name for QuestStepCompletion model
        // If you have a direct Eloquent model, QuestStepCompletion::count() is cleaner.
        // Otherwise, if it's just a table without a dedicated model, DB::table() is appropriate.
        $finishedStepsCount = DB::table('quest_step_completions')->count(); 
        // If QuestStepCompletion model exists and is set up:
        // $finishedStepsCount = QuestStepCompletion::count();

        $publishedQuestsCount = Quest::where('status', 'published')->count();
        
        // Similar to QuestStepCompletion, assuming 'quest_user_completions' is the table name.
        $finishedQuestsCount = DB::table('quest_user_completions')->count();
        // If QuestUserCompletion model exists and is set up:
        // $finishedQuestsCount = QuestUserCompletion::count();

        return response()->json([
            'users' => $userCount,
            'finished_steps' => $finishedStepsCount,
            'published_quests' => $publishedQuestsCount,
            'finished_quests' => $finishedQuestsCount,
        ]);
    }
} 