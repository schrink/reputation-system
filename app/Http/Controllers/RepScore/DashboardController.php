<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestResource;
use App\Models\Quest;
use App\Models\QuestUserCompletion;
use App\Models\TVPlaylist;
use App\Models\User;
use App\Models\ReputationScoreCategory;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $startTime = microtime(true); // Start measuring time

        $user = Auth::user();
        $userCount = User::whereNotNull('afns')->count();

        $visitorData = Cache::remember('matomo_visitor_data_yearly', 60 * 60 * 24, function () {
            $matomoResponse = Http::get('https://apexfusion.matomo.cloud/index.php', [
                'module' => 'API',
                'method' => 'UserCountry.getCountry',
                'idSite' => '1',
                'period' => 'year',
                'date' => 'yesterday',
                'format' => 'JSON',
                'token_auth' => env('MATOMO_API_TOKEN') ?? null,
            ]);

            return $matomoResponse->successful() ? $matomoResponse->json() : [];
        });

        $totalVisitors = array_sum(array_column($visitorData, 'nb_visits'));
        $formattedCountriesData = [];
        foreach ($visitorData as $country) {
            $countryCode = strtoupper($country['code']);
            $visitorCount = $country['nb_visits'];
            $visitorPercentage = $totalVisitors > 0 ? ($visitorCount / $totalVisitors) : 0;
            $estimatedUsers = round($visitorPercentage * $userCount);
            $formattedCountriesData[$countryCode] = ['score' => $estimatedUsers];
        }

        $relevantUsers = User::whereNotNull('profile->profile_address')->whereNotNull('afns')->get();

        // Fetch scores from cache only
        $allScores = User::getAllReputationScores();
        $scores = $user->getReputationScores(true);

        $allQuestsCompleted = QuestUserCompletion::with('quest')
            ->where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->get();

        $questIds = $allQuestsCompleted->pluck('quest.id')->unique();
        $quests = Quest::whereIn('id', $questIds)->get();
        $quests = QuestResource::collection($quests);

        $startOfWeek = Carbon::now()->startOfWeek();
        $weeklyQuestsCompleted = $allQuestsCompleted->where('completed_at', '>=', $startOfWeek)->count();

        $preferredCategory = $user->profile['preferredRole'];
        $preferredCategoryScore = $scores[$preferredCategory] ?? 1;

        $averageScore = count($scores) > 0 ? array_sum($scores) / count($scores) : 0;

        $questsByDay = QuestUserCompletion::where('user_id', $user->id)
            ->whereBetween('created_at', [$startOfWeek, $startOfWeek->copy()->addWeek()])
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

        $topUsers = $relevantUsers->map(function ($user) use ($allScores) {
            $scores = $allScores[$user->id] ?? [];
            $averageScore = count($scores) > 0 ? array_sum($scores) / count($scores) : 0;

            return [
                'id' => $user->id,
                'afns' => $user->afns,
                'totalScore' => $averageScore,
                'categoryId' => (int)($user->profile['preferredRole'] ?? 1),
            ];
        })->sortByDesc('totalScore')
            ->take(5)
            ->values();

        $categories = ReputationScoreCategory::whereIn('id', [1, 2, 3])->get();
        $topCharacters = $categories->map(function ($category) use ($relevantUsers, $allScores) {
            return $relevantUsers->filter(function ($user) use ($category) {
                // Safely check if 'preferredRole' exists and matches the category ID
                return isset($user->profile['preferredRole']) && $user->profile['preferredRole'] == $category->id;
            })->map(function ($user) use ($category, $allScores) {
                $scores = $allScores[$user->id] ?? [];
                $totalScore = count($scores) > 0 ? array_sum($scores) / count($scores) : 0;

                return [
                    'id' => $user->id,
                    'afns' => $user->afns,
                    'scoreInCategory' => $scores[$category->id] ?? 0,
                    'categoryName' => $category->name,
                    'categoryId' => $category->id,
                    'totalScore' => $totalScore,
                ];
            })->sortByDesc('totalScore')
                ->values()
                ->first();
        })->filter()->values();

        $recentActions = QuestUserCompletion::select(
            'quests.name as quest_name',
            'users.afns',
            'users.id as userId',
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
            ->latest('quest_user_completions.created_at')
            ->take(10)
            ->get()
            ->groupBy(fn($completion) => $completion->quest_name . '|' . $completion->afns)
            ->map(function ($groupedItems) {
                $firstItem = $groupedItems->first();
                $pointsArray = $groupedItems->map(fn($item) => [
                    'points' => $item->points,
                    'reputation_score_category_id' => $item->reputation_score_category_id,
                ])->all();

                return [
                    'userId' => $firstItem->userId,
                    'questName' => $firstItem->quest_name,
                    'userAfns' => $firstItem->afns,
                    'preferredRole' => $firstItem->preferred_role,
                    'points' => $pointsArray,
                    'createdAt' => $firstItem->created_at?->toDateTimeString(),
                ];
            })->values();

        $userCountPerRole = DB::table('users')
            ->whereNotNull('afns')
            ->select(DB::raw("profile->>'$.preferredRole' as preferred_role"), DB::raw("COUNT(*) as user_count"))
            ->groupBy('preferred_role')
            ->get()
            ->pluck('user_count', 'preferred_role');

        $categories = ReputationScoreCategory::all();
        $chartData = $categories->map(fn($category) => [
            'value' => $userCountPerRole[$category->id] ?? 0,
            'name' => $category->name,
            'itemStyle' => ['color' => $category->color],
        ])->toArray();

        $preferredRoleId = $user->profile['preferredRole'];

        $uncompletedQuests = Quest::select(
            'quests.id as quest_id',
            'quests.name as quest_name',
            'quest_activity_quest.weight as points',
            'quest_activity_quest.quest_activity_id',
            'quest_activities.reputation_score_category_id'
        )
            ->join('quest_activity_quest', 'quests.id', '=', 'quest_activity_quest.quest_id')
            ->join('quest_activities', 'quest_activity_quest.quest_activity_id', '=', 'quest_activities.id')
            ->whereHas('questActivities', fn($query) => $query->where('reputation_score_category_id', $preferredRoleId))
            ->whereDoesntHave('userCompletions', fn($query) => $query->where('user_id', $user->id)->whereNotNull('completed_at'))
            ->get()
            ->filter(fn($quest) => Quest::find($quest->quest_id)?->canBeUnlockedBy($user))
            ->take(10)
            ->groupBy('quest_id')
            ->map(function ($groupedItems) {
                $firstItem = $groupedItems->first();
                $quest = Quest::find($firstItem->quest_id);
                $badgeMedia = $quest->getFirstMedia('badge');
                $stepsCount = $quest->steps()->count();

                $pointsArray = $groupedItems->map(fn($item) => [
                    'points' => $item->points,
                    'reputation_score_category_id' => $item->reputation_score_category_id,
                ])->all();

                return [
                    'questId' => $firstItem->quest_id,
                    'questName' => $firstItem->quest_name,
                    'preferredRole' => $firstItem->reputation_score_category_id,
                    'points' => $pointsArray,
                    'badgeUrl' => $badgeMedia ? $badgeMedia->getUrl('medium') : null,
                    'steps' => $stepsCount,
                ];
            })->values();

        $latestNews = Cache::remember('latest_news', 120, function () {
            $response = Http::get('https://thefusenews.com/api/public-news', [
                'query' => 'Apex Fusion',
                'limit' => 3,
            ]);

            return $response->successful() ? $response->json('articles') : [];
        });

        $latestNews = collect($latestNews)->map(fn($article) => [
            'title' => $article['title'],
            'thumbnail_image' => $article['thumbnail_image'],
            'resource_href' => $article['resource_href'],
        ]);

        $guideTVItems = $this->getGuideTVItems();

        $endTime = microtime(true);
        $executionTime = round($endTime - $startTime, 2);

        if ($executionTime >= 2.5) { // logging error if execution time is longer than 2.5 seconds
            Log::error('Long page load time', [
                'route' => '/dashboard',
                'method' => 'DashboardController@index',
                'excecution_time_in_seconds' => $executionTime
            ]);
        }

        return Inertia::render('RepScore/Dashboard', [
            'title' => 'Reputation System Dashboard',
            'user' => $user,
            'badgesTotal' => $allQuestsCompleted->count(),
            'scores' => $scores,
            'weeklyQuestsCompleted' => $weeklyQuestsCompleted,
            'allQuestsCompleted' => $quests,
            'preferredCategoryScore' => $preferredCategoryScore,
            'averageScore' => $averageScore,
            'questsByDay' => $questsByDayData,
            'topUsers' => $topUsers,
            'topCharacters' => $topCharacters,
            'recentActions' => $recentActions,
            'chartData' => $chartData,
            'userCount' => $userCount,
            'uncompletedQuests' => $uncompletedQuests,
            'latestNews' => $latestNews,
            'guideTVItems' => $guideTVItems,
            'referralLink' => $user->getReferralLink(),
            'formattedCountriesData' => $formattedCountriesData,
        ]);
    }

    public function repScoreCalculation(){
        return Inertia::render('RepScore/ScoreCalculation', [
            'title' => 'Reputation System - Apex Fusion',
            'repSysFAQ' => [],
            'meta'=>[
                'description'=>'The Reputation System measures your contributions and influence within the Apex Fusion community. By participating in quests and engaging with others, you can build a profile that showcases your expertise and commitment, highlighting your achievements and value to the community.',
                'title'=>'Reputation System - Apex Fusion',
                'og:image'=> asset('reputation-system-thumbnail.png'),
                'og:url'=> URL::to('/'),
            ]
        ]);
    }

    public function getGuideTVItems()
    {
        $playlist = TVPlaylist::where('name', 'Guide')->first();
        return $playlist ? $playlist->items()->with(['tvItem'])->take(4)->get() : collect();
    }
}
