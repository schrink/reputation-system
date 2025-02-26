<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestResource;
use App\Models\Quest;
use App\Models\QuestStepCompletion;
use App\Models\QuestUserCompletion;
use App\Models\TVPlaylist;
use App\Models\User;
use App\Models\ReputationScoreCategory;
use App\Notifications\NewMessageNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $startTime = microtime(true); // Start measuring time
        
        $user = Auth::user();
        $userCount = User::whereNotNull('afns')->count();

        // Fetch visitor data from Matomo API
        $matomoResponse = Http::get('https://apexfusion.matomo.cloud/index.php', [
            'module' => 'API',
            'method' => 'UserCountry.getCountry',
            'idSite' => '1',
            'period' => 'year',
            'date' => 'yesterday',
            'format' => 'JSON',
            'token_auth' => env('MATOMO_API_TOKEN') ?? null,
        ]);




        $visitorData = $matomoResponse->successful() ? $matomoResponse->json() : [];

        // Process visitor data into country percentage
        $totalVisitors = array_sum(array_column($visitorData, 'nb_visits')); // Sum total visits
        $formattedCountriesData = [];

        foreach ($visitorData as $country) {
            $countryCode = strtoupper($country['code']); // Ensure it's uppercase like "US"
            $visitorCount = $country['nb_visits'];

            // Calculate percentage and estimated user count
            $visitorPercentage = $totalVisitors > 0 ? ($visitorCount / $totalVisitors) : 0;
            $estimatedUsers = round($visitorPercentage * $userCount); // Approximate users based on real data

            $formattedCountriesData[$countryCode] = [
                'score' => $estimatedUsers, // Assign estimated users to the map
            ];
        }


//        $user->notify(new NewMessageNotification());
        $scores = $user->getReputationScores();

        // Retrieve all completed quests and eager load the quest relationship
        $allQuestsCompleted = QuestUserCompletion::with('quest')
            ->where('user_id', $user->id)
            ->whereNotNull('completed_at') // Check for non-null completion
            ->get();

        // Extract quest IDs for completed quests
        $questIds = $allQuestsCompleted->pluck('quest.id')->unique();

        // Fetch quests in bulk
        $quests = Quest::whereIn('id', $questIds)->get();
        $quests = QuestResource::collection($quests);

        // Weekly completed quests count
        $startOfWeek = Carbon::now()->startOfWeek();
        $weeklyQuestsCompleted = $allQuestsCompleted->where('completed_at', '>=', $startOfWeek)->count();

        // Preferred category score
        $preferredCategory = $user->profile['preferredRole'];
        $preferredCategoryScore = $scores[$preferredCategory] ?? 1;

        // Calculate average score
        $averageScore = count($scores) > 0 ? array_sum($scores) / count($scores) : 0;

        // Quests completed and started by day for the past week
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

        // Top 5 users by average reputation score
        $topUsers = User::whereNotNull('profile->profile_address')->get()
            ->map(function ($user) {
                $scores = $user->getReputationScores();
                $averageScore = count($scores) > 0 ? array_sum($scores) / count($scores) : 0;

                return [
                    'id' => $user->id,
                    'afns' => $user->afns,
                    'totalScore' => $averageScore,
                    'categoryId' => (int)($user->profile['preferredRole'] ?? 1),
                ];
            })
            ->sortByDesc('totalScore')
            ->take(5)
            ->values();


        // Top user by each category based on total score, displaying score in preferred category
        $categories = ReputationScoreCategory::whereIn('id', [1, 2, 3])->get();
        $topCharacters = $categories->map(function ($category) {
            return User::where('afns', '!=', null)
                ->where('profile->profile_address', '!=', null)
                ->whereNotNull('profile->preferredRole')
                ->get()
                ->filter(function ($user) use ($category) {
                    return $user->profile['preferredRole'] == $category->id;
                })
                ->map(function ($user) use ($category) {
                    $scores = $user->getReputationScores();
                    $totalScore = array_sum($scores) / count($scores);

                    return [
                        'id' => $user->id,
                        'afns' => $user->afns,
                        'scoreInCategory' => $scores[$category->id] ?? 0, // Display score in the user's preferred category
                        'categoryName' => $category->name,
                        'categoryId' => $category->id,
                        'totalScore' => $totalScore
                    ];
                })
                ->sortByDesc('totalScore')
                ->values() // Reindex the array
                ->first();
        })->filter()->values(); // Reindex the final collection


        // Fetch the 5 most recent actions with quests, users, points, avatars, and additional data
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
            ->take(10) // Take more initially to allow for grouping
            ->get()
            ->groupBy(function ($completion) {
                // Group by quest name and user afns for aggregation
                return $completion->quest_name . '|' . $completion->afns;
            })
            ->map(function ($groupedItems) {
                // Take the first item as a base for other fields
                $firstItem = $groupedItems->first();

                // Consolidate points and fetch associated category details
                $pointsArray = $groupedItems->map(function ($item) {
                    return [
                        'points' => $item->points,
                        'reputation_score_category_id' => $item->reputation_score_category_id
                    ];
                })->all();

                return [
                    'userId' => $firstItem->userId,
                    'questName' => $firstItem->quest_name,
                    'userAfns' => $firstItem->afns,
                    'preferredRole' => $firstItem->preferred_role, // User's preferred role ID
                    'points' => $pointsArray,
                    'createdAt' => isset($firstItem->created_at) ? $firstItem->created_at->toDateTimeString() : null,
                ];
            })
            ->values(); // Reset keys for a clean array output

        $userCountPerRole = DB::table('users')
            ->whereNotNull('afns')
            ->select(DB::raw("profile->>'$.preferredRole' as preferred_role"), DB::raw("COUNT(*) as user_count"))
            ->groupBy('preferred_role')
            ->get()
            ->pluck('user_count', 'preferred_role');


        $categories = ReputationScoreCategory::all();

        $chartData = $categories->map(function ($category) use ($userCountPerRole) {
            return [
                'value' => $userCountPerRole[$category->id] ?? 0, // default to 0 if no users for this role
                'name' => $category->name,
                'itemStyle' => ['color' => $category->color]
            ];
        })->toArray();

        $preferredRoleId = $user->profile['preferredRole'];

        // Retrieve four uncompleted quests for the user's preferred role
        $uncompletedQuests = Quest::select(
            'quests.id as quest_id',
            'quests.name as quest_name',
            'quest_activity_quest.weight as points',
            'quest_activity_quest.quest_activity_id',
            'quest_activities.reputation_score_category_id'
        )
            ->join('quest_activity_quest', 'quests.id', '=', 'quest_activity_quest.quest_id')
            ->join('quest_activities', 'quest_activity_quest.quest_activity_id', '=', 'quest_activities.id')
            ->whereHas('questActivities', function ($query) use ($preferredRoleId) {
                $query->where('reputation_score_category_id', $preferredRoleId);
            })
            ->whereDoesntHave('userCompletions', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->whereNotNull('completed_at'); // Exclude completed quests
            })
            ->get()
            ->filter(function ($quest) use ($user) {
                // Check if the quest can be unlocked by the user
                $fullQuest = Quest::find($quest->quest_id);
                return $fullQuest && $fullQuest->canBeUnlockedBy($user);
            })
            ->take(10) // Take more initially to allow for grouping
            ->groupBy('quest_id') // Group by quest ID to ensure uniqueness
            ->map(function ($groupedItems) {
                // Take the first item as a base for other fields
                $firstItem = $groupedItems->first();

                // Fetch the quest to get the badge URL
                $quest = Quest::find($firstItem->quest_id);
                $badgeMedia = $quest->getFirstMedia('badge');
                $stepsCount = $quest->steps()->count();

                // Consolidate points and fetch associated category details
                $pointsArray = $groupedItems->map(function ($item) {
                    return [
                        'points' => $item->points,
                        'reputation_score_category_id' => $item->reputation_score_category_id
                    ];
                })->all();

                return [
                    'questId' => $firstItem->quest_id,
                    'questName' => $firstItem->quest_name,
                    'preferredRole' => $firstItem->reputation_score_category_id, // User's preferred role ID
                    'points' => $pointsArray,
                    'badgeUrl' => $badgeMedia ? $badgeMedia->getUrl('medium') : null,
                    'steps' => $stepsCount,
                ];
            })
            ->values();

        $latestNews = Cache::remember('latest_news', 120, function () {
            $response = Http::get('https://thefusenews.com/api/public-news', [
                'query' => 'Apex Fusion',
                'limit' => 3,
            ]);

            if ($response->successful()) {
                return $response->json('articles');
            } else {
                Log::error("Error fetching news: " . $response->body());
                return []; // Return an empty array if the request fails
            }
        });

        // Ensure $latestNews is a collection
        $latestNews = collect($latestNews)->map(function ($article) {
            return [
                'title' => $article['title'],
                'thumbnail_image' => $article['thumbnail_image'],
                'resource_href' => $article['resource_href'],
            ];
        });

        $guideTVItems = $this->getGuideTVItems();

        $endTime = microtime(true);
        $executionTime = round($endTime - $startTime, 2);

        if($executionTime >= 2.5){ // logging error if execution time is longer than 2.5 seconds
            Log::error('Long page load time', [
                'route' => '/dashboard',
                'method'=>'DashboardController@index',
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

    public function getGuideTVItems()
    {
        $playlist = TVPlaylist::where('name', 'Guide')->first();

        if ($playlist) {
            $tvItems = $playlist->items()->with(['tvItem'])->take(4)->get();
            return $tvItems;
        }

        return collect();
    }
}
