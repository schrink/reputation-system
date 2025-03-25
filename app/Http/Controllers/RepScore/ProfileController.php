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
use Inertia\Inertia;
use Laravel\Jetstream\Agent;


class ProfileController extends Controller
{
    private function getUserProfileData($userId)
    {
        $user = User::with(['socialAccounts' => function ($query) {
            $query->where('show_on_profile', 'yes')
                ->select('provider', 'provider_id', 'user_id');
        }])
            ->where('id', $userId)
            ->first();

        $scores = $user->getReputationScores();

        $totalUsers = User::whereNotNull('afns')->count();
        $userRank = $this->calculateUserRank($user->id);

        // Preferred category score
        $preferredCategory = $user->profile['preferredRole'];
        $preferredCategoryScore = $scores[$preferredCategory] ?? 1;

        $allQuestsCompleted = QuestUserCompletion::with('quest')
            ->where('user_id', $user->id)
            ->whereNotNull('completed_at') // Check for non-null completion
            ->orderBy('completed_at', 'desc') // Order by completion date
            ->get();

        // Extract quest IDs for completed quests
        $questIds = $allQuestsCompleted->pluck('quest.id')->unique();

        // Fetch quests in bulk
        $quests = Quest::whereIn('id', $questIds)
            ->get();
        $quests = QuestResource::collection($quests);

        // Last 3 completed
        $last3Completed = QuestUserCompletion::select(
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
            ->where('quest_user_completions.user_id', $user->id)
            ->latest('quest_user_completions.created_at')
            ->take(10)
            ->get()
            ->groupBy(function ($completion) {
                return $completion->quest_name . '|' . $completion->preferred_role;
            })
            ->map(function ($groupedItems) {
                $firstItem = $groupedItems->first();

                $quest = Quest::find($firstItem->quest_id);
                if (!$quest) {
                    Log::error("Quest not found for quest_id: {$firstItem->quest_id}");

                    $badgeMedia = null;
                    $stepsCount = 0;
                    $questName = $firstItem->quest_name;
                } else {
                    $badgeMedia = $quest->getFirstMedia('badge');
                    $stepsCount = $quest->steps()->count();
                    $questName = $quest->name; // Možete ostaviti i $firstItem->quest_name ako želite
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

        return [
            'user' => $user,
            'scores' => $scores,
            'totalUsers' => $totalUsers,
            'userRank' => $userRank,
            'preferredCategoryScore' => $preferredCategoryScore,
            'quests' => $quests,
            'last3Completed' => $last3Completed,
        ];
    }

    public function index()
    {
        $profileData = $this->getUserProfileData(Auth::id());

        return Inertia::render('RepScore/Profile', [
            'title' => 'Reputation Score Profile',
            'scores' => $profileData['scores'],
            'user' => $profileData['user'],
            'profileData' => [
                'totalUsers' => $profileData['totalUsers'],
                'userRank' => $profileData['userRank'],
                'preferredCategoryScore' => $profileData['preferredCategoryScore'],
                'quests' => $profileData['quests'],
                'last3Completed' => $profileData['last3Completed'],
                'follow' => [
                    'followers' => $profileData['user']->followers()->count(),
                    'following' => $profileData['user']->followings()->count(),
                ],
                'referralLink' => $profileData['user']->getReferralLink(),
            ]
        ]);
    }

    public function otherProfile(Request $request)
    {
        $user = User::where('afns', $request->id)->first();
        if(!$user) return abort('404');

        $profileData = $this->getUserProfileData($user->id);

        return Inertia::render('RepScore/Profile', [
            'title' => 'Reputation Score Profile',
            'user' => $profileData['user'],
            'scores' => $profileData['scores'],
            'isFollowing'=>Auth::user()->isFollowing($user),
            'profileData' => [
                'totalUsers' => $profileData['totalUsers'],
                'userRank' => $profileData['userRank'],
                'preferredCategoryScore' => $profileData['preferredCategoryScore'],
                'quests' => $profileData['quests'],
                'last3Completed' => $profileData['last3Completed'],
                'follow' => [
                    'followers' => $profileData['user']->followers()->count(),
                    'following' => $profileData['user']->followings()->count(),
                ],
                'referralLink' => $profileData['user']->getReferralLink(),
            ]
        ]);
    }
    
    // get profile achievements for any account and display them
    public function profileAchievements(Request $request)
    {
        $user = User::where('afns', $request->id)->first();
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
        // Retrieve all users with their average scores
        $users = User::whereNotNull('afns')->get()
            ->map(function ($user) {
                $scores = $user->getReputationScores();
                $averageScore = count($scores) > 0 ? array_sum($scores) / count($scores) : 0;

                return [
                    'id' => $user->id,
                    'averageScore' => $averageScore,
                ];
            })
            ->sortByDesc('averageScore')
            ->values();

        // Find the rank of the specific user
        $rank = $users->search(function ($user) use ($userId) {
            return $user['id'] === $userId;
        });

        // Rank is zero-based, so add 1 to get the 1-based rank
        return $rank !== false ? $rank + 1 : null;
    }

    public function updateRole(Request $request)
    {
        $user = Auth::user();
        $user->update([
            'profile->preferredRole' => $request->input('selectedCategory'),
        ]);

    }

    public function updateRepScoreProfile(Request $request)
    {
        $user = $request->user();
        $action = app(UpdateUserProfileInformation::class);

        $action->updateRepScoreProfile($user, $request->all());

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
            return back()->with('status', 'wallet-added');
        } else {
            return back()->with('status', 'wallet-not-added');
        }
    }
}
