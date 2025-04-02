<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Http\Resources\Quest2Resource;
use App\Http\Resources\QuestResource;
use App\Models\Quest;
use App\Models\QuestActivity;
use App\Models\QuestLabel;
use App\Models\ReputationScoreCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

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

    # ---- Quest2 ----


    public function questsIndex(Request $request)
    {
        $user = Auth::user();

        $query = Quest::with([
            'steps' => function ($query) {
                $query->orderBy('sort_order', 'asc');
            },
            'steps.stepCompletions' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            },
            'questActivities.reputationScoreCategory',
            'questLabels',
            'userCompletions' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            },
            'dependencies' => function ($query) use ($user) {
                $query->with([
                    'steps',
                    'userCompletions' => function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    },
                ]);
            },
            'dependentQuests' => function ($query) use ($user) {
                $query->with([
                    'steps',
                    'userCompletions' => function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    },
                ])->limit(2);
            }
        ])
            ->withCount('dependentQuests as total_dependent_quests')
            ->withCount(['dependentQuests as has_more_dependents' => function ($query) {
                $query->havingRaw('COUNT(*) > 2');
            }]);

        // Apply filters
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->has('categories')) {
            $query->whereHas('questActivities', function ($q) use ($request) {
                $q->whereHas('reputationScoreCategory', function ($q) use ($request) {
                    $q->whereIn('name', $request->categories);
                });
            });
        }

        if ($request->has('activities')) {
            $query->whereHas('questActivities', fn($q) => $q->whereIn('name', $request->activities));
        }

        if ($request->has('labels')) {
            $query->whereHas('questLabels', fn($q) => $q->whereIn('name', $request->labels));
        }

        if ($request->has('statuses')) {
            $query->where(function ($q) use ($request, $user) {
                foreach ($request->statuses as $status) {
                    switch ($status) {
                        case 'not_started':
                            $q->orWhereDoesntHave('userCompletions', fn($q) => $q->where('user_id', $user->id));
                            break;
                        case 'pending':
                            $q->orWhereHas('userCompletions', fn($q) => $q->where('user_id', $user->id)
                                ->where('completed', false)
                            );
                            break;
                        case 'completed':
                            $q->orWhereHas('userCompletions', fn($q) => $q->where('user_id', $user->id)
                                ->where('completed', true)
                            );
                            break;
                        case 'locked':
                            // Assuming there's a method to check if a quest is locked for a user
                            $q->orWhere(fn($q) => !$q->canBeUnlockedBy($user));
                            break;
                    }
                }
            });
        }

        if ($request->has('min_points') && $request->has('max_points')) {
            $query->whereHas('questActivities', function ($q) use ($request) {
                $q->where('quest_activity_quest.weight', '>=', $request->min_points)
                    ->where('quest_activity_quest.weight', '<=', $request->max_points);
            });
        }

        if ($request->has('step_count')) {
            $query->where(function ($q) use ($request) {
                foreach ($request->step_count as $count) {
                    switch ($count) {
                        case '1':
                            $q->orHas('steps', '=', 1);
                            break;
                        case '1-3':
                            $q->orHas('steps', '>=', 1)->has('steps', '<=', 3);
                            break;
                        case '4-5':
                            $q->orHas('steps', '>=', 4)->has('steps', '<=', 5);
                            break;
                        case '5+':
                            $q->orHas('steps', '>', 5);
                            break;
                    }
                }
            });
        }

        // Apply sorting
        if ($request->has('sort')) {
            switch ($request->sort) {
                case 'newest':
                    $query->orderBy('created_at', 'desc');
                    break;
                case 'points_asc':
                    $query->withSum('questActivities as total_points', DB::raw('quest_activity_quest.weight'))
                        ->orderBy('total_points', 'asc');
                    break;
                case 'points_desc':
                    $query->withSum('questActivities as total_points', DB::raw('quest_activity_quest.weight'))
                        ->orderBy('total_points', 'desc');
                    break;
            }
        } else {
            $query->orderBy('created_at', 'desc'); // Default sorting
        }

        // Pagination
        $quests = $query->paginate(12);

        // Get filter options
        $filterOptions = [
            'categories' => ReputationScoreCategory::distinct()->pluck('name', 'id'),
            'activities' => QuestActivity::select('name')->distinct()->pluck('name'),
            'statuses' => ['not_started', 'pending', 'completed', 'locked', 'rejected'],
            'labels' => QuestLabel::select('name')->distinct()->pluck('name'),
            'max_points' => 1000,
            'step_counts' => ['1', '1-3', '4-5', '5+'],
        ];

        return Inertia::render('RepScore/Quest2', [
            'quests' => Quest2Resource::collection($quests),
            'filters' => $request->all(),
            'filterOptions' => $filterOptions,
        ]);
    }

    public function viewSingleQuest($id)
    {
        $user = Auth::user();

        $quest = Quest::with([
            'steps' => function ($query) {
                $query->orderBy('sort_order', 'asc');
            },
            'steps.stepCompletions' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            },
            'questActivities.reputationScoreCategory',
            'questLabels',
            'userCompletions' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            },
            'dependencies' => function ($query) use ($user) {
                $query->with([
                    'steps',
                    'userCompletions' => function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    },
                ]);
            },
            'dependentQuests' => function ($query) use ($user) {
                $query->with([
                    'steps',
                    'userCompletions' => function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    },
                ])->limit(2);
            },
            'media'
        ])
            ->withCount('dependentQuests as total_dependent_quests')
            ->withCount(['dependentQuests as has_more_dependents' => function ($query) {
                $query->havingRaw('COUNT(*) > 2');
            }])
            ->findOrFail($id);

        return Inertia::render('RepScore/SingleQuest', [
            'quest' => new QuestResource($quest),
        ]);
    }

    public function viewQuestPage($id)
    {
        $user = Auth::user();

        $quest = Quest::with([
            'steps' => function ($query) {
                $query->orderBy('sort_order', 'asc');
            },
            'steps.stepCompletions' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            },
            'questActivities.reputationScoreCategory',
            'questLabels',
            'userCompletions' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            },
            'dependencies' => function ($query) use ($user) {
                $query->with([
                    'steps',
                    'userCompletions' => function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    },
                ]);
            },
            'dependentQuests' => function ($query) use ($user) {
                $query->with([
                    'steps',
                    'userCompletions' => function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    },
                ])->limit(2);
            },
            'media'
        ])
            ->withCount('dependentQuests as total_dependent_quests')
            ->withCount(['dependentQuests as has_more_dependents' => function ($query) {
                $query->havingRaw('COUNT(*) > 2');
            }])
            ->findOrFail($id);

        return Inertia::render('RepScore/QuestPage', [
            'quest' => new QuestResource($quest),
        ]);
    }
}