<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Http\Resources\Quest2Resource;
use App\Http\Resources\QuestResource;
use App\Models\Quest;
use App\Models\QuestActivity;
use App\Models\QuestLabel;
use App\Models\ReputationScoreCategory;
use App\Models\User;
use App\Models\QuestActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\ReputationCalculator;
use App\Services\MvpApiService;
use App\Services\LocalReputationScoreService;
use Illuminate\Support\Facades\Cache;
use App\Models\UserStreakEvent;
use App\Models\PointsByFilterEntry;

class QuestViewController extends Controller
{
    public function __construct(
        protected ReputationCalculator $reputationCalculator,
        protected MvpApiService $mvpApiService
    ){}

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
                    ->where('completed', true)
                    ->whereNull('revoked_at'); // Exclude revoked completions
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
        if (!Auth::user() || !Auth::user()->isSuperAdmin()) {
            abort(403, 'Unauthorized.');
        }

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

        // Check for partner quests
        if ($request->has('questTypes')) {
            $questTypes = $request->questTypes;
            if (is_array($questTypes) && in_array('partner_quest', $questTypes)) {
                $query->whereNotNull('partner_id');
            }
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
                            $q->orWhere(function($q_not_started) use ($user, $request) {
                                $q_not_started->whereDoesntHave('userCompletions', fn($uc) => $uc->where('user_id', $user->id))
                                    // Exclude expired quests unless 'expired' filter is also selected
                                    ->where(function($q_not_expired) use ($request) {
                                        if (!in_array('expired', $request->statuses)) {
                                            $q_not_expired->whereNull('expiry_date')
                                                ->orWhere('expiry_date', '>=', now());
                                        }
                                    });
                            });
                            break;
                        case 'pending':
                            $q->orWhere(function($q_pending) use ($user, $request) {
                                $q_pending->whereHas('userCompletions', fn($uc) => $uc->where('user_id', $user->id)
                                    ->where('completed', false)
                                )
                                // Exclude expired quests unless 'expired' filter is also selected
                                ->where(function($q_not_expired) use ($request) {
                                    if (!in_array('expired', $request->statuses)) {
                                        $q_not_expired->whereNull('expiry_date')
                                            ->orWhere('expiry_date', '>=', now());
                                    }
                                });
                            });
                            break;
                        case 'completed':
                            $q->orWhereHas('userCompletions', fn($uc) => $uc->where('user_id', $user->id)
                                ->where('completed', true)
                            );
                            break;
                        case 'expired':
                            $q->orWhere(function($q_expired) {
                                $q_expired->whereNotNull('expiry_date')
                                    ->where('expiry_date', '<', now());
                            });
                            break;
                        case 'locked':
                            $q->orWhere(function($q_locked) use ($user, $request) {
                                // TODO: Review and fix 'locked' status filtering logic.
                                // Original logic `$q->orWhere(fn($q_lock) => !$q_lock->canBeUnlockedBy($user));` is likely incorrect/inefficient.
                                // Using a placeholder that prevents locked quests from being shown via this filter until fixed.
                                $q_locked->whereRaw('1 = 0');
                                
                                // Exclude expired and completed quests unless their filters are also selected
                                if (!in_array('expired', $request->statuses)) {
                                    $q_locked->where(function($q_not_expired) {
                                        $q_not_expired->whereNull('expiry_date')
                                            ->orWhere('expiry_date', '>=', now());
                                    });
                                }
                                if (!in_array('completed', $request->statuses)) {
                                    $q_locked->whereDoesntHave('userCompletions', fn($uc) => $uc->where('user_id', $user->id)
                                        ->where('completed', true)
                                    );
                                }
                            });
                            break;
                        case 'rejected':
                            $q->orWhere(function($q_rejected) use ($user, $request) {
                                // TODO: Add logic for rejected status
                                
                                // Exclude expired and completed quests unless their filters are also selected
                                if (!in_array('expired', $request->statuses)) {
                                    $q_rejected->where(function($q_not_expired) {
                                        $q_not_expired->whereNull('expiry_date')
                                            ->orWhere('expiry_date', '>=', now());
                                    });
                                }
                                if (!in_array('completed', $request->statuses)) {
                                    $q_rejected->whereDoesntHave('userCompletions', fn($uc) => $uc->where('user_id', $user->id)
                                        ->where('completed', true)
                                    );
                                }
                            });
                             break;
                    }
                }
            });
        } else {
            // NO status filters provided, apply default: exclude completed and expired quests
            $query->whereDoesntHave('userCompletions', function ($q_completed) use ($user) {
                $q_completed->where('user_id', $user->id)->where('completed', true);
            })->where(function($q_expired) {
                $q_expired->whereNull('expiry_date')  // Show quests WITHOUT expiry_date
                    ->orWhere('expiry_date', '>=', now());  // OR quests with future expiry_date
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
        $quests = $query->paginate(15)->appends($request->except('page'));

        // Get filter options
        $maxPoints = DB::table('quest_activity_quest')->max('weight') ?? 0; // Get max weight, default to 0 if table is empty

        $filterOptions = [
            'categories' => ReputationScoreCategory::distinct()->pluck('name', 'id'),
            'activities' => QuestActivity::select('name')->distinct()->pluck('name'),
            'questTypes' => ['partner_quest'],
            'statuses' => ['not_started', 'pending', 'completed', 'expired', 'locked', 'rejected'],
            'labels' => QuestLabel::select('name')->distinct()->pluck('name'),
            'max_points' => $maxPoints,
            'step_counts' => ['1', '1-3', '4-5', '5+'],
        ];

        // --- Prepare Streak Data ---
        $currentStreak = $user->login_streak ?? 0;
        $longestStreak = $user->longest_streak ?? 0;
        $lastClaimDate = $user->last_streak_claim_date; // Already a Carbon instance due to cast
        $canClaimToday = !$lastClaimDate || !$lastClaimDate->isToday();
        $lastMilestoneAwardedCount = $user->last_milestone_awarded_streak_count ?? 0;
        
        // Determine next milestone and progress (mirroring frontend reward structure)
        // Use the same definition as in claimStreak for consistency
        $rewards = [
            3 => 50,
            7 => 200,
            14 => 500,
            30 => 1500,
            60 => 3200,
            90 => 4800,
            120 => 7100,
            150 => 9400,
            180 => 11700,
            210 => 14000,
            365 => 20000
            
        ];
        $nextMilestone = null;
        $upcomingMilestones = [];
        foreach ($rewards as $days => $points) {
            if ($currentStreak < $days) {
                if ($nextMilestone === null) {
                    $nextMilestone = ['days' => $days, 'points' => $points];
                }
            }
            // Find milestones coming *after* the last one awarded
            if ($days > $lastMilestoneAwardedCount) {
                $upcomingMilestones[$days] = ['label' => $days . 'd', 'points' => $points];
            }
        }
        
        // If all defined milestones passed OR no next milestone found (streak >= last defined milestone)
        if ($nextMilestone === null && !empty($rewards)) {
             $lastRewardKey = max(array_keys($rewards));
             $nextMilestone = ['days' => $lastRewardKey, 'points' => $rewards[$lastRewardKey]];
        }
        
        // Determine the 4 milestones to display in the widget
        $widgetMilestones = [];
        $allMilestoneKeys = array_keys($rewards);
        $upcomingMilestoneKeys = array_keys($upcomingMilestones);

        if (count($upcomingMilestoneKeys) >= 4) {
            // If 4 or more upcoming milestones exist, take the first 4
            $widgetMilestoneKeys = array_slice($upcomingMilestoneKeys, 0, 4);
        } else {
            // If fewer than 4 upcoming, take all upcoming + preceding ones to make 4
            $needed = 4 - count($upcomingMilestoneKeys);
            // Find the index of the last awarded milestone
            $lastAwardedIndex = array_search($lastMilestoneAwardedCount, $allMilestoneKeys);
            if ($lastAwardedIndex === false) $lastAwardedIndex = -1; // Handle case where 0 was last awarded
            
            $startIndex = max(0, $lastAwardedIndex - $needed + 1);
            $widgetMilestoneKeys = array_slice($allMilestoneKeys, $startIndex, 4);
            // Ensure we don't exceed bounds if fewer than 4 total milestones exist
            if (count($widgetMilestoneKeys) < 4) {
                 $widgetMilestoneKeys = array_slice($allMilestoneKeys, max(0, count($allMilestoneKeys) - 4), 4);
            }
        }

        // Build the final widgetMilestones array
        foreach($widgetMilestoneKeys as $key) {
            if (isset($rewards[$key])) {
                $widgetMilestones[] = ['label' => $key . 'd', 'points' => $rewards[$key]];
            }
        }
        // Ensure exactly 4 items if possible, padding with last items if necessary
        while (count($widgetMilestones) < 4 && count($allMilestoneKeys) >= 4) {
            $lastKey = end($allMilestoneKeys);
            array_pop($allMilestoneKeys); // Remove last key to avoid duplication in next loop iteration
            if (!in_array($lastKey . 'd', array_column($widgetMilestones, 'label')) && isset($rewards[$lastKey])){
                 array_unshift($widgetMilestones, ['label' => $lastKey . 'd', 'points' => $rewards[$lastKey]]);
            }
        }
        if (count($widgetMilestones) > 4) { // Should not happen with logic above, but safeguard
            $widgetMilestones = array_slice($widgetMilestones, -4, 4);
        }

        // Calculate points already awarded for the current streak
        $currentPoints = 0;
        if ($lastMilestoneAwardedCount > 0 && isset($rewards[$lastMilestoneAwardedCount])) {
            $currentPoints = $rewards[$lastMilestoneAwardedCount];
        }
        
        $targetDays = $nextMilestone ? $nextMilestone['days'] : $currentStreak; // Use current streak if all milestones passed
        // Progress days should be the current streak, capped by the target
        $progressDays = min($currentStreak, $targetDays);
        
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
                'currentPoints' => $currentPoints, // Now reflects awarded points
                'widgetMilestones' => $widgetMilestones, // Pass the dynamic milestones
                'recentEvents' => UserStreakEvent::where('user_id', $user->id)
                    ->latest('created_at')
                    ->limit(5)
                    ->get(['event_type','previous_streak','new_streak','previous_last_login_date','new_last_login_date','reason','app_timezone','client_timezone_offset_minutes','client_local_date','created_at'])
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

        $readOnly = $quest->expiry_date && $quest->expiry_date->isPast();

        return Inertia::render('RepScore/SingleQuest', [
            'quest' => new QuestResource($quest),
            'readOnly' => $readOnly,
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

        // return new QuestResource($quest);

        $readOnly = $quest->expiry_date && $quest->expiry_date->isPast();

        return Inertia::render('RepScore/QuestPage', [
            'quest' => new QuestResource($quest),
            'readOnly' => $readOnly,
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
            return redirect()->back()->with('success', 'Daily streak already claimed today.');
        }

        // Check if the streak is active (login_streak > 0)
        if ($user->login_streak <= 0) {
             return redirect()->back()->with('error', 'No active streak to claim. Log in daily to start building your streak!');
        }

        // Define streak milestones and rewards (Restored definition)
        $streakMilestones = [
            3 => 50,
            7 => 200,
            14 => 500,
            30 => 1500,
            60 => 3200,
            90 => 4800,
            120 => 7100,
            150 => 9400,
            180 => 11700,
            210 => 14000,
            365 => 20000
        ];

        // Determine the final milestone day
        $finalMilestoneDay = !empty($streakMilestones) ? max(array_keys($streakMilestones)) : 0;

        // --- Update User Streak Info --- 
        $user->last_streak_claim_date = Carbon::now();
        if ($user->login_streak > $user->longest_streak) {
            $user->longest_streak = $user->login_streak;
        }

        // --- Check for Milestone Achievement --- 
        $pointsAwarded = 0;
        $achievedMilestoneDay = null;
        $logData = null; // Variable to hold the array data
        $logEntryModel = null; // Variable to hold the created model instance

        foreach (array_keys($streakMilestones) as $milestoneDay) {
            if ($user->login_streak >= $milestoneDay && $milestoneDay > $user->last_milestone_awarded_streak_count) {
                if ($achievedMilestoneDay === null || $milestoneDay > $achievedMilestoneDay) {
                    $achievedMilestoneDay = $milestoneDay;
                }
            }
        }

        if ($achievedMilestoneDay !== null) {
            $pointsAwarded = $streakMilestones[$achievedMilestoneDay];

            // Use the ReputationCalculator service to log points and calculate scores
            try {
                // Get the log data array from the calculator
                $logData = $this->reputationCalculator->logActivityPoints(
                    userId: $user->id,
                    activityId: env('APP_ENV') === 'production' ? 10 : 22, // Streak Milestone Activity ID
                    pointsAwarded: $pointsAwarded,
                    questId: null,
                    source: 'streak_milestone'
                );

                // Create the log entry model instance from the data
                if ($logData) {
                     $logEntryModel = QuestActivityLog::create($logData); // Create the model
                     
                     // DODATI: Update points_by_filter_entries
                     PointsByFilterEntry::updateFromLogEntries([$logData]);
                     
                     Log::info("Daily streak milestone points logged for user {$user->id}", ['log_id' => $logEntryModel->id, 'points' => $pointsAwarded]); // Added log context
                } else {
                     Log::warning("ReputationCalculator::logActivityPoints returned empty data for user {$user->id} streak milestone.");
                }

            } catch (\Exception $e) {
                Log::error("Failed to log streak points using ReputationCalculator for user {$user->id}: " . $e->getMessage());
                // Decide if we should abort or continue without awarding points
                // return redirect()->back()->with('error', 'Failed to log streak points.');
            }

            // Only update last awarded count if logging and model creation was successful
            if ($logEntryModel) { // Check the created model instance
                 $user->last_milestone_awarded_streak_count = $achievedMilestoneDay;
            }
        }

        // --- Reset if final milestone was achieved --- 
        // Note: Reset only if logging was successful for the final milestone
        if ($logEntryModel && $achievedMilestoneDay === $finalMilestoneDay) { // Check the created model instance
            // Reset milestone tracker and streak to start a fresh cycle
            $previousStreak = (int) $user->login_streak;
            $user->last_milestone_awarded_streak_count = 0;
            $user->login_streak = 0;
            Log::info("User {$user->id} completed the final streak milestone ({$finalMilestoneDay} days). Resetting milestone count and streak to start a new cycle.");

            // Log the cycle reset event for auditability
            try {
                UserStreakEvent::create([
                    'user_id' => $user->id,
                    'event_type' => 'cycle_reset',
                    'previous_streak' => $previousStreak,
                    'new_streak' => 0,
                    'previous_last_login_date' => $user->last_login_date,
                    'new_last_login_date' => $user->last_login_date,
                    'reason' => "completed final milestone {$finalMilestoneDay}d; cycle reset",
                    'app_timezone' => config('app.timezone'),
                    'client_timezone_offset_minutes' => session('client_tz_offset_minutes'),
                    'client_local_date' => session('client_local_date'),
                    'source' => 'controller',
                ]);
            } catch (\Throwable $e) {
                // Non-blocking if streak event logging fails
            }
        }

        // Save all user updates first
        $user->save();

        // Log claim event for audit
        try {
            UserStreakEvent::create([
                'user_id' => $user->id,
                'event_type' => 'claim',
                'previous_streak' => null,
                'new_streak' => $user->login_streak,
                'previous_last_login_date' => null,
                'new_last_login_date' => $user->last_login_date,
                'reason' => $achievedMilestoneDay !== null ? "claimed milestone {$achievedMilestoneDay}d for {$pointsAwarded} pts" : 'claimed without milestone',
                'app_timezone' => config('app.timezone'),
                'client_timezone_offset_minutes' => session('client_tz_offset_minutes'),
                'client_local_date' => session('client_local_date'),
                'source' => 'controller',
            ]);
        } catch (\Throwable $e) {
            // Do not block claim if logging fails
        }

        // If a log entry model was created, send it to MVP API
        if ($logEntryModel) { // Check the created model instance
            // Use the service to send the score, passing the model instance
            $this->sendStreakScoreToMvp($user, $logEntryModel);
            // Persist updated total_score and clear dashboard cache for this user
            app(LocalReputationScoreService::class)->refreshAndPersistUserTotalScore($user->id);
            Cache::forget("dashboard_data_user_{$user->id}");
        }

        // Prepare flash messages
        $successMessage = "Daily streak claimed successfully!";
        $milestoneMessage = null;

        if ($achievedMilestoneDay !== null && $pointsAwarded > 0) {
            $milestoneMessage = "Milestone Achieved! {$achievedMilestoneDay} day streak earned you {$pointsAwarded} points!";
        }

        // Return with appropriate flash messages
        return redirect()->back()->with([
            'success' => $successMessage,
            'milestone' => $milestoneMessage
        ]);
    }

    /**
     * Sends the score from a single streak milestone log entry to the external MVP API using MvpApiService.
     *
     * @param User $user
     * @param QuestActivityLog $logEntry
     * @return void
     */
    private function sendStreakScoreToMvp(User $user, QuestActivityLog $logEntry): void
    {
        $walletAddress = $user->wallet_address;
        if (!$walletAddress) {
            Log::warning("Cannot send streak score to MVP for user {$user->id}: missing wallet address.");
            return;
        }

        $activity = QuestActivity::find($logEntry->activity_id);
        if (!$activity || !$activity->identifier) {
             Log::error("Cannot send streak score to MVP for user {$user->id}: Could not find QuestActivity or identifier for activity_id {$logEntry->activity_id}. Skipping send.");
            return;
        }

        // Use the service to send the score
        $success = $this->mvpApiService->sendScore(
            walletAddress: $walletAddress,
            activityIdentifier: $activity->identifier,
            score: (float)$logEntry->score, // Cast score to float
            logId: $logEntry->id // Pass log ID for tracing
        );

        if ($success) {
            // Mark the log entry as sent using the service
            $this->mvpApiService->markLogAsSent($logEntry);

            // Optionally refresh user's cached score
            $user->getReputationScores(true);
        } else {
             // Error is already logged by the service
             // No further action needed here, claim is already complete
        }
    }
}