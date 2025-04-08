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
use Carbon\Carbon;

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

        // Apply status filters OR default behavior
        if ($request->filled('statuses')) {
            // Status filters ARE provided, apply them using OR logic
            $query->where(function ($q) use ($request, $user) {
                foreach ($request->statuses as $status) {
                    switch ($status) {
                        case 'not_started':
                            $q->orWhereDoesntHave('userCompletions', fn($uc) => $uc->where('user_id', $user->id));
                            break;
                        case 'pending':
                            $q->orWhereHas('userCompletions', fn($uc) => $uc->where('user_id', $user->id)
                                ->where('completed', false)
                            );
                            break;
                        case 'completed':
                            $q->orWhereHas('userCompletions', fn($uc) => $uc->where('user_id', $user->id)
                                ->where('completed', true)
                            );
                            break;
                        case 'locked':
                            // TODO: Review and fix 'locked' status filtering logic.
                            // Original logic `$q->orWhere(fn($q_lock) => !$q_lock->canBeUnlockedBy($user));` is likely incorrect/inefficient.
                            // Using a placeholder that prevents locked quests from being shown via this filter until fixed.
                            $q->orWhereRaw('1 = 0'); 
                            break;
                        case 'rejected':
                             // TODO: Add logic for rejected status
                             break;
                    }
                }
            });
        } else {
            // NO status filters provided, apply default: exclude completed quests
            $query->whereDoesntHave('userCompletions', function ($q_completed) use ($user) {
                $q_completed->where('user_id', $user->id)->where('completed', true);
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
        $quests = $query->paginate(15);

        // Get filter options
        $maxPoints = DB::table('quest_activity_quest')->max('weight') ?? 0; // Get max weight, default to 0 if table is empty

        $filterOptions = [
            'categories' => ReputationScoreCategory::distinct()->pluck('name', 'id'),
            'activities' => QuestActivity::select('name')->distinct()->pluck('name'),
            'statuses' => ['not_started', 'pending', 'completed', 'locked', 'rejected'],
            'labels' => QuestLabel::select('name')->distinct()->pluck('name'),
            'max_points' => $maxPoints,
            'step_counts' => ['1', '1-3', '4-5', '5+'],
        ];

        // --- Prepare Streak Data ---
        $currentStreak = $user->login_streak ?? 0;
        $longestStreak = $user->longest_streak ?? 0;
        $lastClaimDate = $user->last_streak_claim_date; // Already a Carbon instance due to cast
        $canClaimToday = !$lastClaimDate || !$lastClaimDate->isToday();
        
        // Determine next milestone and progress (mirroring frontend reward structure)
        // TODO: Make reward structure dynamic/configurable
        $rewards = [
            ['days' => 3, 'points' => 50],
            ['days' => 7, 'points' => 100],
            ['days' => 14, 'points' => 200],
            ['days' => 30, 'points' => 500]
        ];
        $nextMilestone = null;
        foreach ($rewards as $reward) {
            if ($currentStreak < $reward['days']) {
                $nextMilestone = $reward;
                break;
            }
        }
        // If all milestones passed, maybe show the last one or a default state
        if (!$nextMilestone) $nextMilestone = end($rewards);
        
        $targetDays = $nextMilestone['days'];
        // Progress days should be the current streak, capped by the target
        $progressDays = min($currentStreak, $targetDays);
        $currentPoints = 0; // Points are tied to milestones, not daily claim in this setup
        
        return Inertia::render('RepScore/Quest2', [
            'quests' => Quest2Resource::collection($quests),
            'filters' => $request->all(),
            'filterOptions' => $filterOptions,
            'streakData' => [
                'currentStreak' => $currentStreak,
                'longestStreak' => $longestStreak,
                'canClaim' => $canClaimToday,
                'targetDays' => $targetDays,
                'progressDays' => $progressDays,
                'currentPoints' => $currentPoints, // Represents points for *next* milestone target
            ]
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

    /**
     * Handle the daily streak claim request.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function claimStreak(Request $request)
    {
        $user = Auth::user();

        // Check if the user has already claimed today
        if ($user->last_streak_claim_date && $user->last_streak_claim_date->isToday()) {
            return response()->json([
                'success' => false,
                'message' => 'Daily streak already claimed today.'
            ], 400);
        }

        // Check if the streak is active (login_streak > 0)
        if ($user->login_streak <= 0) {
             return response()->json([
                'success' => false,
                'message' => 'No active streak to claim.'
            ], 400);
        }

        // Update last claim date
        $user->last_streak_claim_date = Carbon::now();

        // Update longest streak if current streak is greater
        if ($user->login_streak > $user->longest_streak) {
            $user->longest_streak = $user->login_streak;
        }

        $user->save();

        // Determine points based on streak length (mirroring frontend logic for now)
        // TODO: Make this configurable or link to a points system
        $pointsAwarded = 0;
        // The frontend widget doesn't seem to award points directly on claim,
        // but rather shows potential rewards for hitting milestones.
        // We will return success status for now. Actual point awarding might
        // happen when milestones (3d, 7d, etc.) are hit, potentially via Quest steps.
        // Or a separate point awarding mechanism needs implementation.

        // For now, just confirm the claim was successful.
        return response()->json([
            'success' => true,
            'message' => 'Daily streak claimed successfully!',
            'new_claim_date' => $user->last_streak_claim_date->toIso8601String(),
            'longest_streak' => $user->longest_streak,
            // 'points_awarded' => $pointsAwarded // Add this if points are awarded directly on claim
        ]);
    }
}