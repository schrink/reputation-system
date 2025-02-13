<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestResource;
use App\Models\Quest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class QuestViewController extends Controller
{
    public function listQuests($id = null)
    {
        $user = Auth::user();


        $quests = Quest::with([
            'steps' => function ($query) {
                $query->orderBy('sort_order', 'asc');
            },
            'steps.stepCompletions' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            },
            'questActivities.reputationScoreCategory',
        ])
            ->withCount(['userCompletions as is_completed' => function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->where('completed', true);
            }])
            ->orderBy('is_completed')
            ->get();


        // Razdvajanje na otključane i zaključane
        [$unlocked, $locked] = $quests->partition(function ($quest) use ($user) {
            return $quest->canBeUnlockedBy($user);
        });

        $formattedUnlockedQuests = QuestResource::collection($unlocked)->toArray(request());

        $formattedLockedQuests = QuestResource::collection($locked)->toArray(request());


        $openQuest = null;
        if ($id !== null) {
            $quest = $quests->where('id', $id)->first();
            if ($quest) {
                $openQuest = (new QuestResource($quest))->toArray(request());
            }
        }

        return Inertia::render('RepScore/Quests', [
            'title' => 'Quests',
            'quests' => $formattedUnlockedQuests,
            'lockedQuests' => $formattedLockedQuests,
            'openQuest' => $openQuest,
        ]);
    }

    public function previewQuest(Quest $quest)
    {

        // Ensure all necessary relationships are loaded
        $quest->load([
            'steps' => function ($query) {
                $query->orderBy('sort_order', 'asc');
            },
            'steps.stepCompletions' => function ($query) {
                $query->where('user_id', Auth::id());
            },
            'questActivities.reputationScoreCategory',
            'questLabels',
        ]);

        return Inertia::render('RepScore/QuestPreview', [
            'quest' => (new QuestResource($quest))->toArray(request()), // Convert to array
            'isPreview' => true,
        ]);
    }
}
