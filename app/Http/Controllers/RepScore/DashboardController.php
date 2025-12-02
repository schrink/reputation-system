<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestResource;
use App\Models\Quest;
use App\Models\QuestActivityLog;
use App\Models\QuestUserCompletion;
use App\Models\TVPlaylist;
use App\Models\User;
use App\Models\ReputationScoreCategory;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const CACHE_KEYS = [
        'user_count' => 'user_count_with_afns',
        'visitor_data' => 'matomo_visitor_data_yearly',
        'relevant_users' => 'relevant_users',
        'categories' => 'reputation_score_categories',
        'recent_actions' => 'recent_actions',
        'user_count_per_role' => 'user_count_per_role',
        'guide_tv_items' => 'guide_tv_items',
        'latest_news' => 'latest_news',
    ];

    private const CACHE_TTL = [
        'user_count' => 3600, // 1 hour
        'visitor_data' => 86400, // 24 hours
        'relevant_users' => 300, // 5 minutes
        'categories' => 3600, // 1 hour
        'recent_actions' => 300, // 5 minutes
        'user_count_per_role' => 1800, // 30 minutes
        'guide_tv_items' => 1800, // 30 minutes
        'latest_news' => 120, // 2 minutes
        'uncompleted_quests' => 300, // 5 minutes
    ];

    public function index(): Response
    {
        $user = Auth::user();
        $cacheKey = "dashboard_data_user_{$user->id}";

        $data = Cache::remember($cacheKey, now()->addMinutes(60), function () use ($user) {
            Log::info("Generating fresh dashboard data for user {$user->id}");
            return $this->gatherDashboardData($user);
        });

        return Inertia::render('RepScore/Dashboard', $data);
    }

    private function gatherDashboardData(User $user): array
    {
        // This method will now be called only when the cache is empty.
        // All data fetching logic remains here.
        
        $userCount = $this->getCachedUserCount();
        $scores = $user->getReputationScores(true);
        [$allQuestsCompleted, $quests, $weeklyQuestsCompleted] = $this->getQuestsData($user);
        
        $preferredCategory = $user->profile['preferredRole'];
        $preferredCategoryScore = $scores[$preferredCategory] ?? 1;
        $averageScore = $this->calculateAverageScore($scores);
        $questsByDayData = $this->getQuestsByDayData($user->id, Carbon::now()->startOfWeek());
        $visitorData = $this->getVisitorData();
        $formattedCountriesData = $this->formatCountriesData($visitorData, $userCount);
        $topUsers = $this->getTopUsers();
        $categories = $this->getCachedCategories();
        $topCharacters = $this->getTopCharacters($categories);
        $recentActions = $this->getRecentActions();
        $userCountPerRole = $this->getCachedUserCountPerRole();
        $chartData = $this->generateChartData($categories, $userCountPerRole);
        $uncompletedQuests = $this->getUncompletedQuests($user, $preferredCategory);

        return [
            'title' => 'Reputation System Dashboard',
            'user' => $user,
            'badgesTotal' => $allQuestsCompleted->count(),
            'scores' => $scores,
            'weeklyQuestsCompleted' => $weeklyQuestsCompleted,
            'allQuestsCompleted' => $quests,
            'preferredCategoryScore' => $preferredCategoryScore,
            'averageScore' => $averageScore,
            'questsByDay' => $questsByDayData,
            'userCount' => $userCount,
            'referralLink' => $user->getReferralLink(),
            'topUsers' => $topUsers,
            'topCharacters' => $topCharacters,
            'recentActions' => $recentActions,
            'chartData' => $chartData,
            'uncompletedQuests' => $uncompletedQuests,
            'latestNews' => $this->getLatestNews(),
            'guideTVItems' => $this->getGuideTVItems(),
            'formattedCountriesData' => $formattedCountriesData,
        ];
    }

    private function getCachedUserCount(): int
    {
        return Cache::remember(self::CACHE_KEYS['user_count'], self::CACHE_TTL['user_count'], function () {
            return User::whereNotNull('afns')->count();
        });
    }

    private function getCachedRelevantUsers(): Collection
    {
        return Cache::remember(self::CACHE_KEYS['relevant_users'], self::CACHE_TTL['relevant_users'], function () {
            return User::notBanned()->whereNotNull('profile->profile_address')
                ->whereNotNull('afns')
                ->select('id', 'afns', 'profile')
                ->get();
        });
    }

    private function getCachedCategories(): Collection
    {
        return Cache::remember(self::CACHE_KEYS['categories'], self::CACHE_TTL['categories'], function () {
            return ReputationScoreCategory::whereIn('id', [1, 2, 3])->get();
        });
    }

    private function getCachedUserCountPerRole(): Collection
    {
        return Cache::remember(self::CACHE_KEYS['user_count_per_role'], self::CACHE_TTL['user_count_per_role'], function () {
            return DB::table('users')
                ->whereNotNull('afns')
                ->select(
                    DB::raw("profile->>'$.preferredRole' as preferred_role"),
                    DB::raw("COUNT(*) as user_count")
                )
                ->groupBy('preferred_role')
                ->get()
                ->pluck('user_count', 'preferred_role');
        });
    }

    private function getQuestsData(User $user): array
    {
        // Limit the number of completed quests to fetch initially.
        // We only need a few for the "UserGreeting" widget.
        $allQuestsCompleted = QuestUserCompletion::with(['quest' => function (BelongsTo $query) {
            $query->select('id', 'name'); // Select only needed fields
        }])
            ->where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->select('id', 'quest_id', 'completed_at', 'user_id')
            ->orderBy('completed_at', 'desc')
            ->limit(20) // Limit to the last 20 completed quests
            ->get();

        $questIds = $allQuestsCompleted->pluck('quest.id')->unique();

        // Get quests with media
        $quests = Quest::with(['media', 'questActivities.reputationScoreCategory'])
            ->whereIn('id', $questIds)
            ->get();

        // Count weekly completed quests using same logic as ProfileController:
        // Unique quest_id + Daily Streak (1 if any) + Universe count (for this week only)
        $startOfWeek = Carbon::now()->startOfWeek();
        
        $weeklyUniqueQuestsCount = QuestActivityLog::where('user_id', $user->id)
            ->whereNull('revoked_at') // Only count non-revoked logs
            ->whereNotNull('quest_id') // Must have a quest_id
            ->where('created_at', '>=', $startOfWeek)
            ->distinct('quest_id')
            ->count('quest_id');
        
        $weeklyDailyStreakCount = QuestActivityLog::where('user_id', $user->id)
            ->where('source', 'streak_milestone')
            ->whereNull('revoked_at')
            ->where('created_at', '>=', $startOfWeek)
            ->exists() ? 1 : 0;
        
        $weeklyUniverseCount = QuestActivityLog::where('user_id', $user->id)
            ->where('source', 'universe')
            ->whereNull('revoked_at')
            ->where('created_at', '>=', $startOfWeek)
            ->count();
        
        $weeklyQuestsCompleted = $weeklyUniqueQuestsCount + $weeklyDailyStreakCount + $weeklyUniverseCount;
            
        return [
            $allQuestsCompleted,
            QuestResource::collection($quests), // Use QuestResource
            $weeklyQuestsCompleted
        ];
    }

    private function calculateAverageScore(array $scores): float
    {
        // Average only over active categories (first three)
        $activeCategoryIds = ReputationScoreCategory::whereIn('id', [1, 2, 3])->pluck('id')->toArray();
        $activeScores = array_values(array_intersect_key($scores, array_flip($activeCategoryIds)));
        return count($activeScores) > 0 ? array_sum($activeScores) / count($activeScores) : 0;
    }

    private function generateChartData(Collection $categories, Collection $userCountPerRole): array
    {
        return $categories->map(fn($category) => [
            'value' => $userCountPerRole[$category->id] ?? 0,
            'name' => $category->name,
            'itemStyle' => ['color' => $category->color],
        ])->toArray();
    }

    private function logSlowExecution($executionTime): void
    {
        if ($executionTime >= 1.0) {
            Log::warning('Slow dashboard page execution', [
                'execution_time_seconds' => $executionTime
            ]);
        }
    }

    private function getVisitorData(): array
    {
        return Cache::remember(self::CACHE_KEYS['visitor_data'], self::CACHE_TTL['visitor_data'], function () {
            try {
                $matomoResponse = Http::timeout(5)->get('https://apexfusion.matomo.cloud/index.php', [
                    'module' => 'API',
                    'method' => 'UserCountry.getCountry',
                    'idSite' => '1',
                    'period' => 'year',
                    'date' => 'yesterday',
                    'format' => 'JSON',
                    'token_auth' => env('MATOMO_API_TOKEN') ?? null,
                ]);

                return $matomoResponse->successful() ? $matomoResponse->json() : [];
            } catch (\Exception $e) {
                Log::error('Matomo API call failed', [
                    'error' => $e->getMessage()
                ]);
                return [];
            }
        });
    }

    private function formatCountriesData(array $visitorData, int $userCount): array
    {
        if (empty($visitorData)) {
            return [];
        }

        $totalVisitors = array_sum(array_column($visitorData, 'nb_visits'));
        if ($totalVisitors === 0) {
            return [];
        }

        $formattedData = [];
        foreach ($visitorData as $country) {
            $countryCode = strtoupper($country['code']);
            $visitorCount = $country['nb_visits'];
            $visitorPercentage = $visitorCount / $totalVisitors;
            $estimatedUsers = round($visitorPercentage * $userCount);
            $formattedData[$countryCode] = ['score' => $estimatedUsers];
        }

        return $formattedData;
    }

    private function getQuestsByDayData(int $userId, Carbon $startOfWeek): array
    {
        $questsByDay = QuestUserCompletion::where('user_id', $userId)
            ->whereBetween('created_at', [$startOfWeek, $startOfWeek->copy()->addWeek()])
            ->select('id', 'created_at', 'completed_at')
            ->get()
            ->groupBy(fn($quest) => $quest->created_at->startOfDay()->format('Y-m-d'));

        $questsByDayData = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $startOfWeek->copy()->addDays($i)->format('Y-m-d');
            $questsForDay = $questsByDay->get($date, collect());
            $questsByDayData[$i] = [
                'value' => $questsForDay->whereNotNull('completed_at')->count(),
                'completed' => $questsForDay->whereNull('completed_at')->count(),
            ];
        }

        return $questsByDayData;
    }

    private function getTopUsers(): Collection
    {
        return Cache::remember('dashboard_top_users', self::CACHE_TTL['relevant_users'], function () {
            return User::notBanned()->whereNotNull('afns')
                ->whereNotNull('profile->profile_address')
                ->orderBy('total_score', 'desc')
                ->select('id', 'afns', 'profile', 'total_score')
                ->take(5)
                ->get()
                ->map(function ($user) {
                    return [
                        'id' => $user->id,
                        'afns' => $user->afns,
                        'totalScore' => (float)$user->total_score,
                        'categoryId' => (int)($user->profile['preferredRole'] ?? 1),
                        'preferredGender' => $user->profile['preferredGender'] ?? null,
                    ];
                });
        });
    }

    private function getTopCharacters(Collection $categories): Collection
    {
        return Cache::remember('dashboard_top_characters', self::CACHE_TTL['relevant_users'], function () use ($categories) {
            return $categories->map(function ($category) {
                $topUserInCategory = User::notBanned()->whereNotNull('afns')
                    ->whereNotNull('profile->profile_address')
                    ->where('profile->preferredRole', $category->id)
                    ->orderBy('total_score', 'desc')
                    ->select('id', 'afns', 'profile', 'total_score')
                    ->first();

                if (!$topUserInCategory) {
                    return null;
                }
                
                // We need to get the specific score for that category, which is not stored.
                // For now, we'll just use the total score as a placeholder.
                // A better solution would involve storing category scores separately.
                $scores = $topUserInCategory->getReputationScores();

                return [
                    'id' => $topUserInCategory->id,
                    'afns' => $topUserInCategory->afns,
                    'scoreInCategory' => $scores[$category->id] ?? 0,
                    'categoryName' => $category->name,
                    'categoryId' => $category->id,
                    'totalScore' => (float)$topUserInCategory->total_score,
                    'preferredGender' => $topUserInCategory->profile['preferredGender'] ?? NULL,
                ];
            })->filter()->values();
        });
    }

    private function getRecentActions(): Collection
    {
        return Cache::remember(self::CACHE_KEYS['recent_actions'], self::CACHE_TTL['recent_actions'], function () {
            return QuestUserCompletion::with([
                'user:id,name,email,afns,profile,total_score,wallet_address,banned_at',
                'quest:id,name'
            ])
                ->latest('quest_user_completions.created_at')
                ->take(10)
                ->get()
                ->map(function ($completion) {
                    if (!$completion->user || !$completion->quest || $completion->user->banned_at) {
                        return null;
                    }

                    return [
                        'userId' => $completion->user->id,
                        'questName' => $completion->quest->name,
                        'userAfns' => $completion->user->afns,
                        'preferredRole' => $completion->user->profile['preferredRole'] ?? null,
                        'preferredGender' => $completion->user->profile['preferredGender'] ?? NULL,
                        'totalScore' => (float)$completion->user->total_score,
                        'createdAt' => $completion->created_at?->toDateTimeString(),
                    ];
                })
                ->filter()
                ->values();
        });
    }

    private function getUncompletedQuests(User $user, int $preferredRoleId): Collection
    {
        $cacheKey = "uncompleted_quests_{$user->id}";
        return Cache::remember($cacheKey, self::CACHE_TTL['uncompleted_quests'], function () use ($user, $preferredRoleId) {
            // Get all uncompleted quests with their complete data including media
            $quests = Quest::with(['steps', 'media', 'questActivities'])
                ->select('quests.*')
                ->join('quest_activity_quest', 'quests.id', '=', 'quest_activity_quest.quest_id')
                ->join('quest_activities', 'quest_activity_quest.quest_activity_id', '=', 'quest_activities.id')
                ->whereDoesntHave('userCompletions', fn($query) => $query->where('user_id', $user->id)->whereNotNull('completed_at'))
                ->get()
                ->filter(fn($quest) => $quest->canBeUnlockedBy($user));

            // Split quests into preferred and other categories
            $preferredQuests = $quests->filter(function($quest) use ($preferredRoleId) {
                return $quest->questActivities->contains('reputation_score_category_id', $preferredRoleId);
            });
            
            $otherQuests = $quests->reject(function($quest) use ($preferredRoleId) {
                return $quest->questActivities->contains('reputation_score_category_id', $preferredRoleId);
            });

            // Combine preferred quests first, then other quests, and take first 10
            $combinedQuests = $preferredQuests->merge($otherQuests)->take(10);

            // Group quests by ID
            return $combinedQuests->groupBy('id')
                ->map(function ($groupedItems) {
                    $quest = $groupedItems->first();

                    // Get points data from quest activities
                    $pointsArray = $quest->questActivities->map(fn($activity) => [
                        'points' => $activity->pivot->weight,
                        'reputation_score_category_id' => $activity->reputation_score_category_id,
                    ])->all();

                    $badgeMedia = $quest->getFirstMedia('badge');

                    return [
                        'questId' => $quest->id,
                        'questName' => $quest->name,
                        'preferredRole' => $quest->questActivities->first()?->reputation_score_category_id,
                        'points' => $pointsArray,
                        'badgeUrl' => $badgeMedia ? $badgeMedia->getUrl('medium') : null,
                        'steps' => $quest->steps->count(),
                    ];
                })->values();
        });
    }

    private function getLatestNews(): Collection
    {
        return Cache::remember(self::CACHE_KEYS['latest_news'], self::CACHE_TTL['latest_news'], function () {
            try {
                $response = Http::timeout(3)->get('https://thefusenews.com/api/public-news', [
                    'query' => 'Apex Fusion',
                    'limit' => 3,
                ]);

                return collect($response->successful() ? $response->json('articles') : [])->map(fn($article) => [
                    'title' => $article['title'],
                    'thumbnail_image' => $article['thumbnail_image'],
                    'resource_href' => $article['resource_href'],
                ]);
            } catch (\Exception $e) {
                Log::error('News API call failed', [
                    'error' => $e->getMessage()
                ]);
                return collect();
            }
        });
    }


    public function repScoreCalculation()
    {
        $user = Auth::user();
        $preferredRole = $user && isset($user['profile']['preferredRole']) ? $user['profile']['preferredRole'] : 1;

        return Inertia::render('RepScore/ScoreCalculation', [
            'title' => 'Reputation System - Apex Fusion',
            'meta' => [
                'description' => 'The Reputation System measures your contributions and influence within the Apex Fusion community. By participating in quests and engaging with others, you can build a profile that showcases your expertise and commitment, highlighting your achievements and value to the community.',
                'title' => 'Reputation System - Apex Fusion',
                'og:image' => asset('reputation-system-thumbnail.png'),
                'og:url' => URL::to('/'),
            ],
            'preferredRole'=> $preferredRole,
            'backUrl' => (function(){ // This function is used to get the previous URL and check if it is a valid page (not an asset file)
                $previousUrl = url()->previous();
                $previousHost = parse_url($previousUrl, PHP_URL_HOST);
                $currentHost = env('REP_DOMAIN');

                // Check if the previous URL is a valid page (not an asset file)
                $isAssetFile = preg_match('/\.(css|js|png|jpg|jpeg|gif|svg|ico|woff|woff2|ttf|eot|map)$/i', $previousUrl);

                if ($previousHost !== $currentHost || $isAssetFile || empty($previousUrl)) {
                    return route('rep.dashboard');
                }
                return $previousUrl;
            })()
        ]);
    }
    
    public function airdropIndex()
    {
        return Inertia::render('RepScore/Airdrop', [
            'title' => 'Reputation System - Apex Fusion',
            'meta' => [
                'description' => 'The Airdrop page explains how your reputation score and quest participation can qualify you for exclusive rewards in the Apex Fusion community. Learn how to maximize your impact and eligibility by engaging in quests and building your profile.',
                'title' => 'Airdrop - Apex Fusion',
                'og:image' => asset('reputation-system-thumbnail.png'),
                'og:url' => URL::to('/'),
            ],
            'backUrl' => (function(){ // This function is used to get the previous URL and check if it is a valid page (not an asset file)
                $previousUrl = url()->previous();
                $previousHost = parse_url($previousUrl, PHP_URL_HOST);
                $currentHost = env('REP_DOMAIN');

                // Check if the previous URL is a valid page (not an asset file)
                $isAssetFile = preg_match('/\.(css|js|png|jpg|jpeg|gif|svg|ico|woff|woff2|ttf|eot|map)$/i', $previousUrl);

                if ($previousHost !== $currentHost || $isAssetFile || empty($previousUrl)) {
                    return route('rep.dashboard');
                }
                return $previousUrl;
            })()
        ]);
    }

    public function getGuideTVItems()
    {
        return Cache::remember(self::CACHE_KEYS['guide_tv_items'], self::CACHE_TTL['guide_tv_items'], function () {
            $playlist = TVPlaylist::where('name', 'Guide')->first();
            return $playlist ? $playlist->items()->with(['tvItem'])->take(4)->get() : collect();
        });
    }

    // API endpoints for lazy loading
    public function getRecentActivities()
    {
        $allScores = User::getAllReputationScores();
        $recentActions = $this->getRecentActions();
        
        return response()->json([
            'recentActions' => $recentActions
        ]);
    }

    public function getLeaderboardData()
    {
        $relevantUsers = $this->getCachedRelevantUsers();
        $allScores = User::getAllReputationScores();
        $topUsers = $this->getTopUsers();
        
        return response()->json([
            'topUsers' => $topUsers
        ]);
    }

    public function getCategoriesData()
    {
        $categories = $this->getCachedCategories();
        $userCountPerRole = $this->getCachedUserCountPerRole();
        $chartData = $this->generateChartData($categories, $userCountPerRole);
        
        return response()->json([
            'chartData' => $chartData
        ]);
    }

    public function getUncompletedQuestsData()
    {
        $user = Auth::user();
        $preferredCategory = $user->profile['preferredRole'];
        $uncompletedQuests = $this->getUncompletedQuests($user, $preferredCategory);
        
        return response()->json([
            'uncompletedQuests' => $uncompletedQuests
        ]);
    }
}
