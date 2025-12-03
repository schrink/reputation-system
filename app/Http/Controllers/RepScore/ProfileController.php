<?php

namespace App\Http\Controllers\RepScore;

use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Controllers\Controller;
use App\Http\Resources\QuestResource;
use App\Models\Quest;
use App\Models\QuestUserCompletion;
use App\Models\ReputationScoreCategory;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\BadgeElement;
use App\Models\QuestActivityLog;
use App\Models\QuestActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Laravel\Jetstream\Agent;


class ProfileController extends Controller
{
    private const CACHE_KEYS = [
        'user_profile_data' => 'user_profile_data_',
        'user_rank' => 'user_rank_',
        'total_users' => 'total_users_with_afns',
        'user_completed_quests' => 'user_completed_quests_',
        'last_completed_quests' => 'last_completed_quests_',
        'user_followers' => 'user_followers_',
        'user_following' => 'user_following_',
        'completed_quests_count' => 'completed_quests_count_',
        'category_stats' => 'user_category_stats_',
    ];

    private const CACHE_TTL = [
        'user_profile_data' => 900, // 15 minutes
        'user_rank' => 1800, // 30 minutes
        'total_users' => 3600, // 1 hour
        'user_completed_quests' => 600, // 10 minutes
        'last_completed_quests' => 600, // 10 minutes
        'user_followers' => 300, // 5 minutes
        'user_following' => 300, // 5 minutes
    ];

    private function getUserProfileData($userId)
    {
        $partialData = request()->header('X-Inertia-Partial-Data');
        $isHeavyRequest = !$partialData || ($partialData && str_contains($partialData, 'pageData'));
        
        $cacheSuffix = $isHeavyRequest ? '_heavy' : '_light';
        $cacheKey = self::CACHE_KEYS['user_profile_data'] . $userId . $cacheSuffix;
        
        $cachedData = Cache::remember($cacheKey, self::CACHE_TTL['user_profile_data'], function () use ($userId, $isHeavyRequest) {
            $user = User::with(['socialAccounts' => function ($query) {
                $query->where('show_on_profile', 'yes')
                    ->select('provider', 'provider_id', 'user_id');
            }])
                ->where('id', $userId)
                ->first();

            if (!$user) {
                return null;
            }

            $data = ['user' => $user];

            if ($isHeavyRequest) {
                $scores = $user->getReputationScores();
                $preferredCategory = $user->profile['preferredRole'] ?? null;
                $preferredCategoryScore = $preferredCategory ? ($scores[$preferredCategory] ?? 1) : 1;

                $data = array_merge($data, [
                    'scores' => $scores,
                    'preferredCategoryScore' => $preferredCategoryScore,
                    'quests' => $this->getCachedCompletedQuests($user->id),
                    'last3Completed' => $this->getCachedLastCompletedQuests($user->id),
                    'completedQuestsCount' => $this->getCachedCompletedQuestsCount($user->id),
                    'categoryStats' => $this->getCachedCategoryStats($user->id),
            'categoryActivities' => $this->getCachedCategoryActivities($user->id),
                ]);
            } else {
                $data = array_merge($data, [
                    'scores' => [],
                    'preferredCategoryScore' => 1,
                    'quests' => ['data' => []],
                    'last3Completed' => [],
                    'completedQuestsCount' => $this->getCachedCompletedQuestsCount($user->id),
                    'categoryStats' => [],
                ]);
            }
            return $data;
        });

        
        // Apply privacy flags outside of the cached block using a fresh user read
        if ($cachedData && isset($cachedData['user'])) {
            $freshUser = User::select('id', 'name', 'email', 'profile')->find($userId);
            if ($freshUser) {
                $privacy = is_array($freshUser->profile) ? $freshUser->profile : (array) $freshUser->profile;

                $cachedUser = $cachedData['user'];
                $maskedProfile = is_array($cachedUser->profile) ? $cachedUser->profile : (array) $cachedUser->profile;

                // Name
                $cachedUser->name = ($privacy['show_on_profile_name'] ?? false) ? $freshUser->name : null;
                // Email
                $cachedUser->email = ($privacy['show_on_profile_email'] ?? false) ? $freshUser->email : null;
                // Country inside profile
                $maskedProfile['country'] = ($privacy['show_on_profile_country'] ?? false)
                    ? ($privacy['country'] ?? null)
                    : null;
                $cachedUser->profile = $maskedProfile;

                $cachedData['user'] = $cachedUser;
            }
        }

        return $cachedData;
    }

    private function getCachedTotalUsers()
    {
        return Cache::remember(self::CACHE_KEYS['total_users'], self::CACHE_TTL['total_users'], function () {
            return User::notBanned()->whereNotNull('afns')->count();
        });
    }

    private function getCachedUserRank($userId)
    {
        $cacheKey = self::CACHE_KEYS['user_rank'] . $userId;
        
        return Cache::remember($cacheKey, self::CACHE_TTL['user_rank'], function () use ($userId) {
            return $this->calculateUserRank($userId);
        });
    }
    
    // @todo implement, not implemented yet
    /* private function getCachedUserRankByCategoryAndMonth($userId)
    {
        $categoryId = 1; // only for citizen tasks
        $timephrame = 'september_2025'; // september_2025

        $cacheKey = self::CACHE_KEYS['user_monthly_rank'] . $userId;
        
        return Cache::remember($cacheKey, self::CACHE_TTL['user_monthly_rank'], function () use ($userId, $categoryId, $timephrame) {
            return $this->calculateUserRankByCategoryAndMonth($userId, $categoryId, $timephrame);
        });
    } */

    private function getCachedCompletedQuests($userId)
    {
        $cacheKey = self::CACHE_KEYS['user_completed_quests'] . $userId;
        
        return Cache::remember($cacheKey, self::CACHE_TTL['user_completed_quests'], function () use ($userId) {
            $allQuestsCompleted = QuestUserCompletion::with('quest')
                ->where('user_id', $userId)
                ->whereNotNull('completed_at')
                ->orderBy('completed_at', 'desc')
                ->get();

            $questIds = $allQuestsCompleted->pluck('quest.id')->unique();

            $quests = Quest::whereIn('id', $questIds)
                ->with(['media']) // Eager load media to avoid N+1 problem
                ->get();
                
            return QuestResource::collection($quests);
        });
    }

    private function getCachedLastCompletedQuests($userId)
    {
        $cacheKey = self::CACHE_KEYS['last_completed_quests'] . $userId;
        
        return Cache::remember($cacheKey, self::CACHE_TTL['last_completed_quests'], function () use ($userId) {
            return QuestUserCompletion::select(
                'quests.id as quest_id',
                'quests.name as quest_name',
                'users.profile->preferredRole as preferred_role',
                'quest_activity_quest.weight as points',
                'quest_activity_quest.quest_activity_id',
                'quest_activities.reputation_score_category_id',
                'quest_user_completions.created_at'
            )
                ->join('quests', 'quest_user_completions.quest_id', '=', 'quests.id')
                ->join('quest_activity_quest', 'quests.id', '=', 'quest_activity_quest.quest_id')
                ->join('quest_activities', 'quest_activity_quest.quest_activity_id', '=', 'quest_activities.id')
                ->join('users', 'quest_user_completions.user_id', '=', 'users.id')
                ->whereNull('users.banned_at')
                ->where('quest_user_completions.user_id', $userId)
                ->latest('quest_user_completions.created_at')
                ->take(10)
                ->get()
                ->groupBy(function ($completion) {
                    return $completion->quest_name . '|' . $completion->preferred_role;
                })
                ->map(function ($groupedItems) {
                    $firstItem = $groupedItems->first();

                    // Load quest once and cache the result for better performance
                    $quest = Quest::find($firstItem->quest_id);
                    if (!$quest) {
                        Log::error("Quest not found for quest_id: {$firstItem->quest_id}");

                        $badgeMedia = null;
                        $stepsCount = 0;
                        $questName = $firstItem->quest_name;
                    } else {
                        $badgeMedia = $quest->getFirstMedia('badge');
                        $stepsCount = $quest->steps()->count();
                        $questName = $quest->name;
                    }

                    $pointsArray = $groupedItems->map(function ($item) {
                        return [
                            'points' => $item->points,
                            'reputation_score_category_id' => $item->reputation_score_category_id,
                        ];
                    })->all();

                    return [
                        'questId' => $firstItem->quest_id,
                        'questName' => $questName,
                        'preferredRole' => $firstItem->preferred_role,
                        'points' => $pointsArray,
                        'createdAt' => isset($firstItem->created_at) ? $firstItem->created_at->toDateTimeString() : null,
                        'badgeUrl' => $badgeMedia ? $badgeMedia->getUrl('medium') : null,
                        'steps' => $stepsCount,
                    ];
                })
                ->values();
        });
    }

    private function getCachedCompletedQuestsCount($userId)
    {
        $cacheKey = self::CACHE_KEYS['completed_quests_count'] . $userId;

        return Cache::remember($cacheKey, self::CACHE_TTL['user_completed_quests'], function () use ($userId) {
            // 1. Count unique quest_id completed across all categories (deduplicated)
            $uniqueQuestsCount = QuestActivityLog::where('user_id', $userId)
                ->whereNull('revoked_at') // Only count non-revoked logs
                ->whereNotNull('quest_id') // Must have a quest_id
                ->distinct('quest_id')
                ->count('quest_id');
            
            // 2. Add 1 for Daily Streak (if any)
            $dailyStreakCount = QuestActivityLog::where('user_id', $userId)
                ->where('source', 'streak_milestone')
                ->whereNull('revoked_at')
                ->exists() ? 1 : 0;
            
            // 3. Add Universe count (count of universe logs)
            $universeCount = QuestActivityLog::where('user_id', $userId)
                ->where('source', 'universe')
                ->whereNull('revoked_at')
                ->count();
            
            return $uniqueQuestsCount + $dailyStreakCount + $universeCount;
        });
    }

    private function getCachedCategoryStats($userId)
    {
        $cacheKey = 'user_category_stats_' . $userId;
        
        return Cache::remember($cacheKey, 600, function () use ($userId) {
            $stats = [];
            
            // Get all categories
            $categories = ReputationScoreCategory::all();
            
            foreach ($categories as $category) {
                // Get all activities for this category
                $activities = QuestActivity::where('reputation_score_category_id', $category->id)->get();
                
                $categoryStats = [
                    'questCount' => 0,
                    'totalPoints' => 0,
                    'questIds' => []
                ];
                
                foreach ($activities as $activity) {
                    // Get the latest non-revoked log for this activity to get total_points
                    $latestLog = QuestActivityLog::where('user_id', $userId)
                        ->where('activity_id', $activity->id)
                        ->whereNull('revoked_at') // Only count non-revoked logs
                        ->orderBy('created_at', 'desc')
                        ->orderBy('id', 'desc')
                        ->first();
                    
                    if ($latestLog) {
                        // Count unique non-revoked quests for this activity
                        $uniqueQuests = QuestActivityLog::where('user_id', $userId)
                            ->where('activity_id', $activity->id)
                            ->whereNotNull('quest_id')
                            ->whereNull('revoked_at') // Only count non-revoked logs
                            ->distinct('quest_id')
                            ->count('quest_id');
                        
                        // Only sum quest-source points for this activity (exclude special sources)
                        $questPointsForActivity = QuestActivityLog::where('user_id', $userId)
                            ->where('activity_id', $activity->id)
                            ->where('source', 'quest')
                            ->whereNull('revoked_at')
                            ->sum('points');

                        // Include activities only when there is at least 1 completed quest
                        if ($uniqueQuests > 0) {
                            $categoryStats['totalPoints'] += $questPointsForActivity;
                            $categoryStats['questCount'] += $uniqueQuests;
                        }
                    }
                }
                
                // Special handling for Daily Streak (only for Citizen category - ID 1)
                if ($category->id === 1) {
                    $dailyStreakPoints = $this->getDailyStreakPoints($userId);
                    if ($dailyStreakPoints > 0) {
                        $categoryStats['totalPoints'] += $dailyStreakPoints;
                        $categoryStats['questCount'] += 1; // Count Daily Streak as 1 "quest"
                    }
                }
                
                // Special handling for Apex Universe (only for Citizen category - ID 1)
                if ($category->id === 1) {
                    $universePoints = $this->getUniversePoints($userId);
                    if ($universePoints > 0) {
                        $categoryStats['totalPoints'] += $universePoints;
                        $categoryStats['questCount'] += $this->getUniverseCount($userId); // Count universe activities
                    }
                }
                
                if ($categoryStats['questCount'] > 0 || $categoryStats['totalPoints'] > 0) {
                    $stats[$category->id] = [
                        'questCount' => $categoryStats['questCount'],
                        'totalPoints' => $categoryStats['totalPoints']
                    ];
                }
            }
            
            return $stats;
        });
    }

    private function getCachedCategoryQuests($userId)
    {
        $cacheKey = 'user_category_quests_' . $userId;
        
        return Cache::remember($cacheKey, 600, function () use ($userId) {
            $categoryQuests = [];
            
            // Get completed non-revoked quests with their category information
            $questLogs = QuestActivityLog::where('user_id', $userId)
                ->whereNull('revoked_at') // Only count non-revoked logs
                ->with(['quest:id,name'])
                ->select('quest_id', 'reputation_score_category_id', 'points')
                ->get();
            
            // Group by category and collect quest details
            foreach ($questLogs as $log) {
                $categoryId = $log->reputation_score_category_id;
                
                if (!isset($categoryQuests[$categoryId])) {
                    $categoryQuests[$categoryId] = [];
                }
                
                // Add quest details if not already added
                $questKey = $log->quest_id;
                if (!isset($categoryQuests[$categoryId][$questKey])) {
                    $categoryQuests[$categoryId][$questKey] = [
                        'questId' => $log->quest_id,
                        'questName' => $log->quest ? $log->quest->name : 'Unknown Quest',
                        'totalPoints' => 0,
                        'activityCount' => 0
                    ];
                }
                
                $categoryQuests[$categoryId][$questKey]['totalPoints'] += $log->points;
                $categoryQuests[$categoryId][$questKey]['activityCount']++;
            }
            
            // Convert to array and limit to top 3 quests per category
            foreach ($categoryQuests as $categoryId => $quests) {
                $categoryQuests[$categoryId] = array_values(
                    array_slice(
                        array_map(function($quest) {
                            return $quest;
                        }, $quests), 
                        0, 
                        3
                    )
                );
            }
            
            return $categoryQuests;
        });
    }

    private function getCachedCategoryActivities($userId)
    {
        $cacheKey = 'user_category_activities_' . $userId;
        
        return Cache::remember($cacheKey, 600, function () use ($userId) {
            $categoryActivities = [];
            
            // Get all categories
            $categories = ReputationScoreCategory::all();
            
            foreach ($categories as $category) {
                // Get all activities for this category
                $activities = QuestActivity::where('reputation_score_category_id', $category->id)->get();
                
                $categoryActivities[$category->id] = [];
                
                foreach ($activities as $activity) {
                    // Get the latest non-revoked log for this activity to get total_points
                    $latestLog = QuestActivityLog::where('user_id', $userId)
                        ->where('activity_id', $activity->id)
                        ->whereNull('revoked_at') // Only count non-revoked logs
                        ->orderBy('created_at', 'desc')
                        ->orderBy('id', 'desc')
                        ->first();
                    
                    if ($latestLog) {
                        // Count unique non-revoked quests for this activity
                        $uniqueQuests = QuestActivityLog::where('user_id', $userId)
                            ->where('activity_id', $activity->id)
                            ->whereNotNull('quest_id')
                            ->whereNull('revoked_at') // Only count non-revoked logs
                            ->distinct('quest_id')
                            ->count('quest_id');
                        
                        // Sum quest-only points for this activity (exclude special sources)
                        $totalPoints = QuestActivityLog::where('user_id', $userId)
                            ->where('activity_id', $activity->id)
                            ->where('source', 'quest')
                            ->whereNull('revoked_at')
                            ->sum('points');
                        
                        // Include activities only when there is at least 1 quest completed
                        if ($uniqueQuests > 0) {
                            $categoryActivities[$category->id][] = [
                                'activityId' => $activity->id,
                                'activityName' => $activity->name,
                                'questCount' => max($uniqueQuests, 1), // At least 1 for special activities
                                'totalPoints' => $totalPoints
                            ];
                        }
                    }
                }
                
                // Special handling for Daily Streak (only for Citizen category - ID 1)
                if ($category->id === 1) {
                    $dailyStreakPoints = $this->getDailyStreakPoints($userId);
                    if ($dailyStreakPoints > 0) {
                        $dailyStreakDays = $this->getDailyStreakDays($userId);
                        $milestoneCount = $this->getDailyStreakCount($userId);
                        
                        $categoryActivities[$category->id][] = [
                            'activityId' => 'daily-streak', // Special virtual ID
                            'activityName' => 'Daily Streak',
                            'questCount' => $dailyStreakDays, // Show cumulative streak days in Quests column
                            'totalPoints' => $dailyStreakPoints,
                            'milestoneCount' => $milestoneCount, // Add milestone count for parentheses
                            'isVirtual' => true // Flag to indicate this is virtual
                        ];
                    }
                }
                
                // Special handling for Apex Universe (only for Citizen category - ID 1)
                if ($category->id === 1) {
                    $universePoints = $this->getUniversePoints($userId);
                    
                    if ($universePoints > 0) {
                        $categoryActivities[$category->id][] = [
                            'activityId' => 'apex-universe', // Special virtual ID
                            'activityName' => 'Apex Universe',
                            'questCount' => $this->getUniverseCount($userId), // Show universe activities count
                            'totalPoints' => $universePoints,
                            'isVirtual' => true // Flag to indicate this is virtual
                        ];
                    }
                }
                
                // Sort by total points descending and limit to top 10 (increased to ensure virtual activities are visible)
                usort($categoryActivities[$category->id], function($a, $b) {
                    return $b['totalPoints'] <=> $a['totalPoints'];
                });
                
                $categoryActivities[$category->id] = array_slice($categoryActivities[$category->id], 0, 10);
            }
            
            return $categoryActivities;
        });
    }

    private function logSlowExecution($method, $executionTime): void
    {
        if ($executionTime >= 1.0) {
            Log::warning('Slow profile page execution', [
                'method' => $method,
                'execution_time_seconds' => $executionTime
            ]);
        }
    }

    public function index()
    {
        $startTime = microtime(true);
        $user = Auth::user();
        $pageData = $this->getUserProfileData($user->id);

        $pageData['isFollowing'] = false; // Not applicable for own profile
        $pageData['follow'] = [
            'followers' => $this->getCachedFollowerCount($user->id),
            'following' => $this->getCachedFollowingCount($user->id),
        ];
        $pageData['referralLink'] = $pageData['user']->getReferralLink();
        
        // Fetch rank and total users separately to ensure they are always correct
        $pageData['userRank'] = $this->getCachedUserRank($user->id);
        $pageData['totalUsers'] = $this->getCachedTotalUsers();

        $executionTime = round(microtime(true) - $startTime, 2);
        $this->logSlowExecution('index', $executionTime);

        return Inertia::render('RepScore/Profile', [
            'title' => 'Reputation Score Profile',
            'pageData' => $pageData,
        ]);
    }

    public function otherProfile(Request $request)
    {
        $startTime = microtime(true);
        
        // Check if this is a social user (contains '-unreg' pattern)
        if (str_contains($request->id, '-unreg')) {
            // For social users, extract username and find by username
            $username = str_replace('-unreg', '', $request->id);
            $user = User::where('name', 'like', $username . '%')->first();
        } else {
            // For wallet users, find by afns
            $user = User::where('afns', $request->id)->first();
        }
        
        if(!$user || $user->isBanned()) return abort('404');

        $pageData = $this->getUserProfileData($user->id);

        // Add null check for Auth::user()
        $currentUser = Auth::user();
        if (!$currentUser) {
            return redirect()->route('rep.index');
        }

        $pageData['isFollowing'] = $currentUser->isFollowing($user);
        $pageData['follow'] = [
            'followers' => $this->getCachedFollowerCount($user->id),
            'following' => $this->getCachedFollowingCount($user->id),
        ];
        $pageData['referralLink'] = $pageData['user']->getReferralLink();

        // Fetch rank and total users separately
        $pageData['userRank'] = $this->getCachedUserRank($user->id);
        $pageData['totalUsers'] = $this->getCachedTotalUsers();

        $executionTime = round(microtime(true) - $startTime, 2);
        $this->logSlowExecution('otherProfile', $executionTime);

        return Inertia::render('RepScore/Profile', [
            'title' => 'Reputation Score Profile',
            'pageData' => $pageData,
        ]);
    }


    /**
     * Display the achievements page for a specific user.
     *
     * This method retrieves a user by their username (for social accounts, identified by a '-unreg' suffix)
     * or by their AFNS (for wallet users). It then fetches all associated quest activity logs,
     * groups them by quest, and structures the data for rendering on the achievements page.
     * Pagination is controlled by the `page` and `perPage` GET parameters.
     * 
     * Aborts with a 404 error if the user is not found.
     */
    public function profileAchievements(Request $request)
    {
        // Check if this is a social user (contains '-unreg' pattern)
        if (str_contains($request->id, '-unreg')) {
            // For social users, extract username and find by name
            $username = str_replace('-unreg', '', $request->id);
            $user = User::where('name', 'like', $username . '%')->first();
        } else {
            // For wallet users, find by afns
            $user = User::where('afns', $request->id)->first();
        }
        
        if(!$user || $user->isBanned()) return abort('404');

        // determining if we should order by 'desc' (default), or 'asc'.
        $orderBy = 'desc';
        if ($request->has('orderBy')) {
            $orderBy = $request->get('orderBy') === 'asc' ? 'asc' : 'desc';
        }
        
        // determining if we should select quests of a specific badge type
        $badgeType = NULL;
        $showPartnerQuests = NULL;
        if ($request->has('filter')) {
            $userEnteredFilter = $request->get('filter');

            // if user filtered by 'partner', show partner quests. 
            if($userEnteredFilter === 'partner'){
                $showPartnerQuests = true;
            // ...otherwise, filter by badgeType
            } else {
                $possibleBadgeTypes = [
                    'badge' => ['badge'],
                    'nft' => ['nft','soulbound']
                ];
                
                if (array_key_exists($userEnteredFilter, $possibleBadgeTypes)) {
                    $badgeType = $possibleBadgeTypes[$userEnteredFilter];
                }
            }
            
        }

        
        // Query to get non-revoked quest activity logs for a specific user. Joining quest_activities and reputation_score_categories as well.
        $ungroupedData = QuestActivityLog::where('quest_activity_logs.user_id', $user->id)
            ->whereNull('quest_activity_logs.revoked_at') // Only count non-revoked logs
            ->join('quests', 'quests.id', '=', 'quest_activity_logs.quest_id')
            ->when($badgeType !== null, function ($query) use ($badgeType) {
                if (count($badgeType) > 1) {
                    $query->whereIn('quests.badge_type', $badgeType);
                } else {
                    $query->where('quests.badge_type', $badgeType[0]);
                }
            })
            ->when($showPartnerQuests === true, function ($query) {
                $query->whereNotNull('quests.partner_id');
            })
            ->leftJoin('partners', 'quests.partner_id', '=', 'partners.id')
            ->join('quest_activities', 'quest_activities.id', '=', 'quest_activity_logs.activity_id')
            ->join('reputation_score_categories', 'reputation_score_categories.id', '=', 'quest_activity_logs.reputation_score_category_id')
            ->select(
                'quest_activity_logs.*', // Select all columns from quest_activity_logs
                'quest_activities.name as activity_name', // Alias the name from quest_activities
                'reputation_score_categories.name as reputation_score_category_name', // Alias the name from reputation_score_categories
                'quests.status as quest_status',
                // badge data
                'quests.badge',
                'quests.badge_type',
                // partner data (if available, otherwise will be null due to leftJoin above)
                'quests.partner_id',
                'partners.name as partner_name',
                'partners.website as partner_website',
                'partners.logo_image as partner_logo_image',
            )
            ->when(!(Auth::check() && Auth::user()->isSuperAdmin()), function ($query) {
                // Only filter draft quests if user is not a superadmin
                $query->where('quests.status', 'published');
            })
            ->orderBy('quest_activity_logs.created_at', $orderBy)
            ->get();
        
        
        // return $ungroupedData;


        // Getting all quests resources, which will contain the badge. Used later in this method.
        $questIds = $ungroupedData->pluck('quest_id')->unique()->values();
        $quests = Quest::whereIn('id', $questIds)
            ->with(['media']) // Eager load media to avoid N+1 problem
            ->get();
        $questResources = QuestResource::collection($quests);
        

        // group data by questId first, and map through it to format the quest completion data structure
        $data = $ungroupedData->groupBy('quest_id');
        $organizedData = $data->map(function ($activities, $questId) use ($questResources) {
            
            // Group activities by their activity_id using map
            $groupedByActivity = $activities->groupBy('activity_id');

            $activitiesOverview = $groupedByActivity->map(function ($activityGroup, $activityId) {
                // create activityDetails item to be added to the activities_list item
                $activityDetails = $activityGroup->map(function ($activity) {
                    return [
                        'activity_id' => $activity->activity_id,
                        'quest_activity_name' => $activity->activity_name,
                        'weight' => $activity->weight,
                        'points' => $activity->points,
                        'created_at' => $activity->created_at,
                        'reputation_score_category_id' => $activity->reputation_score_category_id,
                        'reputation_score_category_name' => $activity->reputation_score_category_name,
                        // 'updated_at' => $activity->updated_at
                        // 'total_points' => $activity->total_points,
                        // 'score' => $activity->score,
                        // 'weighted_score' => $activity->weighted_score,
                    ];
                })->values();

                return [
                    'activity_id' => $activityId,
                    'quest_activity_name' => $activityGroup[0]['activity_name'],
                    'reputation_score_category_id' => $activityGroup[0]['reputation_score_category_id'],
                    'reputation_score_category_name' => $activityGroup[0]['reputation_score_category_name'],
                    'weight' => $activityGroup[0]['weight'],
                    'points_per_activity' => $activityGroup[0]['points'],
                    'times_completed' => $activityGroup->count(),
                    'total_points' =>  $activityGroup->count() * $activityGroup[0]['points'],
                    'activities_list' => $activityDetails
                ];
            })->values();

            // getting badge for specific quest from $questResources defined above
            $questResource = $questResources->where('id', $questId)->first() ?? null;
            $badge = $questResource ? $questResource->toArray(request())['badge'] ?? NULL : NULL;

            return [
                'quest_id' => $questId,
                'is_partner_quest'=> $activities[0]['partner_id'] ? true : false,

                // Only add partner_data if this is a partner quest
                ...((isset($activities[0]['partner_id']) && !is_null($activities[0]['partner_id'])) ? [
                    'partner_data' => [
                        'partner_name'      => $activities[0]['partner_name']      ? $activities[0]['partner_name']      : null,
                        'partner_website'   => $activities[0]['partner_website']   ? $activities[0]['partner_website']   : null,
                        'partner_logo_image'=> $activities[0]['partner_logo_image']? $activities[0]['partner_logo_image']: null,
                    ]
                ] : []),

                'badge'=> $badge,
                // 'badge_data'=> json_decode($activities[0]['badge']),
                'badge_type'=> $activities[0]['badge_type'],
                'latest_activity_created_at'=> $activities[0]['created_at'], // since its sorted by created_at, this is the latest activity for a quest
                'activities_overview' => $activitiesOverview,
                // 'activities_list' => $activities // for debugging if necessary, do not include in response
            ];
        })->values();

        /* Pagination */
        // Get the perPage value from the query parameter, defaulting to 10
        $perPage = 10;
        if ($request->has('perPage')) {
            $perPageParam = $request->input('perPage');
            // $allowedPerPageValues = [1, 5, 10, 20, 50];
            $allowedPerPageValues = [5, 10, 20, 50];
            if (in_array((int)$perPageParam, $allowedPerPageValues)) {
                $perPage = (int)$perPageParam;
            }
        }

        $numOfQuests = count($organizedData);
        $totalPages = ceil($numOfQuests / $perPage);

        // Get the current page from the query parameter, defaulting to 1
        $currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;

        // If page is out of range, deliver all data but completed_quests is empty
        if ($currentPage <= 0 || $currentPage > $totalPages) {
            $paginatedData = [];
        } else {
            $offset = ($currentPage - 1) * $perPage;
            if ($organizedData instanceof \Illuminate\Support\Collection) {
                $paginatedData = $organizedData->slice($offset, $perPage)->values();
            } else {
                $paginatedData = array_slice($organizedData, $offset, $perPage);
            }
        }

        // Return the organized data
        $achievementsData = [
            'pagination_data'=>[
                'perPage' => $perPage,
                'currentPage' => $currentPage,
                'totalPages' => $totalPages,
            ],
            'completed_quests' => $paginatedData,
        ];

        // debug line to see sorted data
        /* if (isset($_GET['data']) && $_GET['data'] == 1) {
            return $achievementsData;
        } */

        $profileData = $this->getUserProfileData($user->id);

        return Inertia::render('RepScore/Achievements/Achievements', [
            'title' => 'Reputation Score Profile',
            'user' => $profileData['user'],
            'pageData' => $achievementsData,
            'currentLoginStreak' => $user->login_streak ?? 0,
            'lastMilestoneAwardedCount' => $user->last_milestone_awarded_streak_count ?? 0,
            'referralLink' => $user->getReferralLink(),
            'referralPoints' => $user->referralPointsEarned() ?? 'N/A',
            'totalReferrals' => $user->referrals->count() ?? 'N/A',
        ]);
    }


    public function edit(Request $request)
    {
        $user = Auth::user();
        $sessions = $this->getUserSessions($user, $request);
        $countries = $this->getCountriesWithFlags();


        return Inertia::render('RepScore/Profile/Edit', [
            'title' => 'Edit Profile',
            'sessions' => $sessions,
            'countries' => $countries,
        ]);
    }

    public function updateBio(Request $request)
    {
        $request->validate([
            'bio' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        $user->update([
            'profile->bio' => $request->input('bio'),
        ]);

        $this->invalidateUserCache($user->id);

        return redirect()->route('rep.profile')->with('success', 'Bio updated successfully.');
    }

    private function getUserSessions($user, $request)
    {
        $rawSessions = DB::table('sessions')->where('user_id', $user->id)->get();
        $sessions = [];

        foreach ($rawSessions as $session) {
            $agent = new Agent();
            $agent->setUserAgent($session->user_agent);

            $sessions[] = [
                'agent' => [
                    'is_desktop' => $agent->isDesktop(),
                    'platform' => $agent->platform(),
                    'browser' => $agent->browser(),
                ],
                'ip_address' => $session->ip_address,
                'is_current_device' => $session->id === $request->session()->getId(),
                'last_active' => \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
            ];
        }

        return $sessions;
    }

    private function getCountriesWithFlags()
    {
        $countries = countries();

        return collect($countries)->map(function ($country, $code) {
            return [
                'name' => $country['name'] ?? null,
                'iso' => strtolower($country['iso_3166_1_alpha2'] ?? ''),
                'flag' => $country['emoji'] ?? '',
            ];
        })->values();
    }

    // Getting all time user rank based on reputation score
    public function calculateUserRank($userId)
    {
        return Cache::remember('user_rank_' . $userId, 3600, function () use ($userId) {
            $user = User::find($userId);

            if (!$user || is_null($user->total_score)) {
                return null; // or a default rank
            }

            // Count users with a higher total_score
            $higherRankedCount = User::where('total_score', '>', $user->total_score)->count();

            // Rank is 1 + the number of users with a higher score
            return $higherRankedCount + 1;
        });
    }

        
    // Returns Repdrop rank info (monthly and all-time rank and total users)
    // for the specified user, month (`datePeriod`, e.g. '2025-10'), and category (e.g. 'citizen').
    // Consumed by the frontend to display the user's leaderboard position for airdrop eligibility.
    // 
    // Request params:
    //   - userId (integer, required): ID of the user to get rank info for
    //   - datePeriod (string, required): Month in 'YYYY-MM' format (e.g. '2025-10')
    //   - categoryId (integer, required): Category ID (e.g. 1 for 'citizen')
    public function apiGetProfilePageRepdropRankInfo(Request $request)
    {
        // validate input params
        $validator = \Illuminate\Support\Facades\Validator::make([
			'userId' => $request->query('userId'),
			'datePeriod' => $request->query('datePeriod'),
			'categoryId' => $request->query('categoryId'),
		], [
			'userId' => 'required|integer',
			'datePeriod' => ['required', 'string', 'in:2025-10, 2025-11, 2025-12'], // only October, November, December 2025 allowed. @todo add other months here if necessary
			'categoryId' => 'required|integer|in:1,2,3', // citizen,  mason, and sentinel categories allowed. @todo add senator category here if necessary
		]);

		if ($validator->fails()) {
			return response()->json([
				'message' => 'The given data was invalid.',
				'errors' => $validator->errors(),
			], 422);
		}

		$validated = $validator->validated();

        // convert to int and assign to variables
        $userId = (int) $validated['userId'];
        $datePeriod = $validated['datePeriod'];
        $categoryId = (int) $validated['categoryId'];

        // get user and check if exists
        $user = User::find($userId);
        if(!$user) return response()->json(['error' => 'User not found'], 404);

        // get rank data
        $rankData = $user->getRepdropRanks($userId, $datePeriod, $categoryId);

        // return rank data
        return response()->json(
            [
                'monthly_category_rank' => $rankData['monthly_category_rank'],
                'all_time_category_rank' => $rankData['all_time_category_rank'],
                'all_time_category_total_users' => $rankData['all_time_category_total_users'],
            ]
        );
    }

    public function updateRole(Request $request)
    {
        $user = Auth::user();
        $user->update([
            'profile->preferredRole' => $request->input('selectedCategory'),
        ]);

        $this->invalidateUserCache($user->id);
    }

    public function updateGender(Request $request)
    {
        $request->validate([
            'selectedGender' => 'required|string|in:masculine,feminine',
        ]);

        $user = Auth::user();
        $user->update([
            'profile->preferredGender' => $request->input('selectedGender'),
        ]);

        $this->invalidateUserCache($user->id);
    }

    public function updateRepScoreProfile(Request $request)
    {
        $user = $request->user();
        $action = app(UpdateUserProfileInformation::class);

        $action->updateRepScoreProfile($user, $request->all());
        
        $this->invalidateUserCache($user->id);

        return back()->with('status', 'profile-information-updated');
    }

    public function addWallet(Request $request)
    {
        $scriptApiUrl = config('services.verification.base_url');

        $params = [
            'walletAddress' => $request->address,
            'network' => 'prime',
            'signature' => $request->signature,
            'isTestnet' => false,
            'isStakingAddress' => false];
        $response = Http::post("{$scriptApiUrl}/api/scripts/WalletVerification", $params);
        Log::info('addWallet: API response', ['response' => $response->json()]);

        if ($response->json()['result'] === 'success') {
            SocialAccount::updateOrCreate(
                ['user_id' => Auth::id(), 'provider' => 'prime', 'provider_id' => $request->address]
            );
            
            $this->invalidateUserCache(Auth::id());
            
            return back()->with('status', 'wallet-added');
        } else {
            return back()->with('status', 'wallet-not-added');
        }
    }

    private function getCachedFollowerCount($userId)
    {
        $cacheKey = self::CACHE_KEYS['user_followers'] . $userId;
        
        return Cache::remember($cacheKey, self::CACHE_TTL['user_followers'], function () use ($userId) {
            $user = User::find($userId);
            return $user ? $user->followers()->count() : 0;
        });
    }
    
    private function getCachedFollowingCount($userId)
    {
        $cacheKey = self::CACHE_KEYS['user_following'] . $userId;
        
        return Cache::remember($cacheKey, self::CACHE_TTL['user_following'], function () use ($userId) {
            $user = User::find($userId);
            return $user ? $user->followings()->count() : 0;
        });
    }

    private function invalidateUserCache($userId)
    {
        Cache::forget(self::CACHE_KEYS['user_profile_data'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_rank'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_completed_quests'] . $userId);
        Cache::forget(self::CACHE_KEYS['last_completed_quests'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_followers'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_following'] . $userId);
        Cache::forget(self::CACHE_KEYS['completed_quests_count'] . $userId);
        Cache::forget(self::CACHE_KEYS['category_stats'] . $userId);
    }

    private function clearUserCache($userId): void
    {
        Cache::forget(self::CACHE_KEYS['user_profile_data'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_rank'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_completed_quests'] . $userId);
        Cache::forget(self::CACHE_KEYS['last_completed_quests'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_followers'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_following'] . $userId);
        Cache::forget(self::CACHE_KEYS['completed_quests_count'] . $userId);
        Cache::forget(self::CACHE_KEYS['category_stats'] . $userId);
    }

    // API endpoints for lazy loading
    public function getProfileQuests($userId = null)
    {
        $userId = $userId ?? Auth::id();
        $quests = $this->getCachedCompletedQuests($userId);
        
        return response()->json([
            'quests' => $quests
        ]);
    }

    public function getProfileAchievements($userId = null)
    {
        $userId = $userId ?? Auth::id();
        $last3Completed = $this->getCachedLastCompletedQuests($userId);
        
        return response()->json([
            'last3Completed' => $last3Completed
        ]);
    }

    public function getProfileStats($userId = null)
    {
        $userId = $userId ?? Auth::id();
        $userRank = $this->getCachedUserRank($userId);
        $totalUsers = $this->getCachedTotalUsers();
        
        return response()->json([
            'userRank' => $userRank,
            'totalUsers' => $totalUsers
        ]);
    }

    // This method is now only used in one place, but we'll keep it for now.
    private function calculateAverageScore(array $scores): float
    {
        // Average only over active categories (first three)
        $activeCategoryIds = ReputationScoreCategory::whereIn('id', [1, 2, 3])->pluck('id')->toArray();
        $activeScores = array_values(array_intersect_key($scores, array_flip($activeCategoryIds)));
        return count($activeScores) > 0 ? array_sum($activeScores) / count($activeScores) : 0;
    }

    /**
     * Get Daily Streak points for a user from streak_milestone logs (Citizen category)
     */
    private function getDailyStreakPoints($userId): int
    {
        return QuestActivityLog::where('user_id', $userId)
            ->where('source', 'streak_milestone')
            ->whereNull('revoked_at') // Exclude revoked logs
            ->sum('points');
    }

    /**
     * Get Daily Streak milestone count for a user (Citizen category)
     */
    private function getDailyStreakCount($userId): int
    {
        return QuestActivityLog::where('user_id', $userId)
            ->where('source', 'streak_milestone')
            ->whereNull('revoked_at') // Exclude revoked logs
            ->count();
    }

    /**
     * Get cumulative Daily Streak days for a user
     */
    private function getDailyStreakDays($userId): int
    {
        $user = User::find($userId);
        return $user ? $user->login_streak : 0;
    }

    /**
     * Get Apex Universe points for a user (Citizen category)
     */
    private function getUniversePoints($userId): int
    {
        return QuestActivityLog::where('user_id', $userId)
            ->where('source', 'universe')
            ->whereNull('revoked_at') // Exclude revoked logs
            ->sum('points');
    }

    /**
     * Get Apex Universe activities count for a user (Citizen category)
     */
    private function getUniverseCount($userId): int
    {
        return QuestActivityLog::where('user_id', $userId)
            ->where('source', 'universe')
            ->whereNull('revoked_at') // Exclude revoked logs
            ->count();
    }
}
