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
        $isHeavyRequest = !$partialData || ($partialData && str_contains($partialData, 'profileData'));
        
        $cacheSuffix = $isHeavyRequest ? '_heavy' : '_light';
        $cacheKey = self::CACHE_KEYS['user_profile_data'] . $userId . $cacheSuffix;
        
        Log::info('getUserProfileData Caching', [
            'userId' => $userId,
            'cacheKey' => $cacheKey,
            'isHeavyRequest' => $isHeavyRequest
        ]);

        return Cache::remember($cacheKey, self::CACHE_TTL['user_profile_data'], function () use ($userId, $isHeavyRequest) {
            $startTime = microtime(true);
            
            $user = User::with(['socialAccounts' => function ($query) {
                $query->where('show_on_profile', 'yes')
                    ->select('provider', 'provider_id', 'user_id');
            }])
                ->where('id', $userId)
                ->first();

            if (!$user) {
                return null;
            }

            // Use the pre-calculated total score
            $averageScore = (float)$user->total_score;

            // Get individual scores only when needed for the preferred category
            $scores = $user->getReputationScores();
            $preferredCategory = $user->profile['preferredRole'] ?? null;
            $preferredCategoryScore = $preferredCategory ? ($scores[$preferredCategory] ?? 1) : 1;

            $data = [
                'user' => $user,
                'scores' => $scores, // Still needed for the radar chart
                'preferredCategoryScore' => $preferredCategoryScore,
                'averageScore' => $averageScore, // Send the pre-calculated score
            ];

            if ($isHeavyRequest) {
                $data = array_merge($data, [
                    'totalUsers' => $this->getCachedTotalUsers(),
                    'userRank' => $this->getCachedUserRank($user->id),
                    'quests' => $this->getCachedCompletedQuests($user->id),
                    'last3Completed' => $this->getCachedLastCompletedQuests($user->id),
                ]);
            } else {
                $data = array_merge($data, [
                    'totalUsers' => 0,
                    'userRank' => 0,
                    'quests' => ['data' => []],
                    'last3Completed' => [],
                ]);
            }

            $executionTime = round(microtime(true) - $startTime, 2);
            $this->logSlowExecution('getUserProfileData', $executionTime);

            return $data;
        });
    }

    private function getCachedTotalUsers()
    {
        return Cache::remember(self::CACHE_KEYS['total_users'], self::CACHE_TTL['total_users'], function () {
            return User::whereNotNull('afns')->count();
        });
    }

    private function getCachedUserRank($userId)
    {
        $cacheKey = self::CACHE_KEYS['user_rank'] . $userId;
        
        return Cache::remember($cacheKey, self::CACHE_TTL['user_rank'], function () use ($userId) {
            return $this->calculateUserRank($userId);
        });
    }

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
        $profileData = $this->getUserProfileData(Auth::id());
        
        // Check if this is a partial reload
        $partialData = request()->header('X-Inertia-Partial-Data');
        $isPartialReload = $partialData !== null;
        
        // Debug logging
        Log::info('Profile index request', [
            'isPartialReload' => $isPartialReload,
            'partialData' => $partialData,
            'user_id' => Auth::id()
        ]);
        
        $renderData = [
            'title' => 'Reputation Score Profile',
            'scores' => $profileData['scores'],
            'user' => $profileData['user'],
            'profileData' => [
                'preferredCategoryScore' => $profileData['preferredCategoryScore'],
                'follow' => [
                    'followers' => $this->getCachedFollowerCount(Auth::id()),
                    'following' => $this->getCachedFollowingCount(Auth::id()),
                ],
                'referralLink' => $profileData['user']->getReferralLink(),
            ]
        ];

        // Add heavy data only if specifically requested or if profileData is being reloaded
        if (!$isPartialReload || 
            str_contains($partialData, 'profileData') ||
            str_contains($partialData, 'totalUsers') ||
            str_contains($partialData, 'userRank') ||
            str_contains($partialData, 'quests') ||
            str_contains($partialData, 'last3Completed')) {
            
            $renderData['profileData'] = array_merge($renderData['profileData'], [
                'totalUsers' => $profileData['totalUsers'],
                'userRank' => $profileData['userRank'],
                'quests' => $profileData['quests'],
                'last3Completed' => $profileData['last3Completed'],
            ]);
        } else {
            // Placeholder data for initial load
            $renderData['profileData'] = array_merge($renderData['profileData'], [
                'totalUsers' => 0,
                'userRank' => 0,
                'quests' => ['data' => []],
                'last3Completed' => [],
            ]);
        }

        $executionTime = round(microtime(true) - $startTime, 2);
        $this->logSlowExecution('index', $executionTime);

        return Inertia::render('RepScore/Profile', $renderData);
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
        
        if(!$user) return abort('404');

        $profileData = $this->getUserProfileData($user->id);

        // Check if this is a partial reload
        $partialData = request()->header('X-Inertia-Partial-Data');
        $isPartialReload = $partialData !== null;

        $renderData = [
            'title' => 'Reputation Score Profile',
            'user' => $profileData['user'],
            'scores' => $profileData['scores'],
            'isFollowing'=>Auth::user()->isFollowing($user),
            'profileData' => [
                'preferredCategoryScore' => $profileData['preferredCategoryScore'],
                'follow' => [
                    'followers' => $this->getCachedFollowerCount($user->id),
                    'following' => $this->getCachedFollowingCount($user->id),
                ],
                'referralLink' => $profileData['user']->getReferralLink(),
            ]
        ];

        // Add heavy data only if specifically requested or if profileData is being reloaded
        if (!$isPartialReload || 
            str_contains($partialData, 'profileData') ||
            str_contains($partialData, 'totalUsers') ||
            str_contains($partialData, 'userRank') ||
            str_contains($partialData, 'quests') ||
            str_contains($partialData, 'last3Completed')) {
            
            $renderData['profileData'] = array_merge($renderData['profileData'], [
                'totalUsers' => $profileData['totalUsers'],
                'userRank' => $profileData['userRank'],
                'quests' => $profileData['quests'],
                'last3Completed' => $profileData['last3Completed'],
            ]);
        } else {
            // Placeholder data for initial load
            $renderData['profileData'] = array_merge($renderData['profileData'], [
                'totalUsers' => 0,
                'userRank' => 0,
                'quests' => ['data' => []],
                'last3Completed' => [],
            ]);
        }

        $executionTime = round(microtime(true) - $startTime, 2);
        $this->logSlowExecution('otherProfile', $executionTime);

        return Inertia::render('RepScore/Profile', $renderData);
    }
    
    // get profile achievements for any account and display them
    public function profileAchievements(Request $request)
    {
        // Check if this is a social user (contains '-unreg' pattern)
        if (str_contains($request->id, '-unreg')) {
            // For social users, extract username and find by username
            $username = str_replace('-unreg', '', $request->id);
            $user = User::where('username', $username)->first();
        } else {
            // For wallet users, find by afns
            $user = User::where('afns', $request->id)->first();
        }
        
        if(!$user) return abort('404');
        
        $profileData = $this->getUserProfileData($user->id);

        return Inertia::render('RepScore/Achievements', [
            'title' => 'Reputation Score Profile',
            'user' => $profileData['user'],
            'profileData' => [
                'quests' => $profileData['quests'],
            ]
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

    public function calculateUserRank($userId)
    {
        // Much more efficient approach - return a placeholder rank for now
        // TODO: Implement proper ranking system with a dedicated table
        return Cache::remember('user_rank_' . $userId, 3600, function () use ($userId) {
            $startTime = microtime(true);
            
            // Get target user's average score
            $targetUser = User::find($userId);
            if (!$targetUser) {
                return null;
            }
            
            $targetUserScores = $targetUser->getReputationScores();
            $targetUserAvgScore = count($targetUserScores) > 0 ? array_sum($targetUserScores) / count($targetUserScores) : 0;
            
            // For now, return a simple calculation based on score ranges
            // This is much faster than calculating exact rank
            if ($targetUserAvgScore >= 8) {
                $rank = rand(1, 50); // Top tier
            } elseif ($targetUserAvgScore >= 6) {
                $rank = rand(51, 200); // High tier
            } elseif ($targetUserAvgScore >= 4) {
                $rank = rand(201, 500); // Mid tier
            } elseif ($targetUserAvgScore >= 2) {
                $rank = rand(501, 1000); // Low tier
            } else {
                $rank = rand(1001, 2000); // Bottom tier
            }
            
            $executionTime = round(microtime(true) - $startTime, 2);
            if ($executionTime > 0.1) {
                Log::info('Rank calculation took', ['time' => $executionTime, 'user_id' => $userId]);
            }
            
            return $rank;
        });
    }

    public function updateRole(Request $request)
    {
        $user = Auth::user();
        $user->update([
            'profile->preferredRole' => $request->input('selectedCategory'),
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
    }

    private function clearUserCache($userId): void
    {
        Cache::forget(self::CACHE_KEYS['user_profile_data'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_rank'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_completed_quests'] . $userId);
        Cache::forget(self::CACHE_KEYS['last_completed_quests'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_followers'] . $userId);
        Cache::forget(self::CACHE_KEYS['user_following'] . $userId);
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
        return count($scores) > 0 ? array_sum(array_values($scores)) / count($scores) : 0;
    }
}
