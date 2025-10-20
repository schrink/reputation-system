<?php

namespace App\Http\Controllers;

use App\Models\BadgeElement;
use App\Models\Quest;
use App\Models\ReputationScoreCategory;
use App\Services\IdentityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;
use Laravel\Jetstream\Agent;

class RepScoreController extends Controller
{
    public $identityService;

    public function __construct()
    {
        $this->identityService = new IdentityService();
    }

    public function index()
    {
        return Inertia::render('RepScore/HomePage', [
            'title' => 'Reputation Score',
        ]);
    }

    public function dashboard()
    {
        $user = Auth::user();
        $user['reputationScore'] = $user->getReputationCategoryData();


        return Inertia::render('RepScore/Dashboard', [
            'title' => 'Reputation System Dashboard',
            'user' => $user,
            'badges' => [1, 2, 3],
            'badges_total' => 20,
        ]);
    }

    public function afns()
    {
        return Inertia::render('RepScore/Afns', [
            'title' => 'Register Name Service',
        ]);
    }

    public function quests()
    {
        $user = Auth::user();
        $userId = $user->id;
        $reputationScoreCategory = $user->getReputationCategoryData();

        $quests = $this->getQuests($userId);
        $badgeElements = $this->getBadgeElements($quests);

        $quests = $this->formatQuests($quests, $userId, $badgeElements);

        return Inertia::render('RepScore/Quests', [
            'title' => 'Quests',
            'reputationScoreCategory' => $reputationScoreCategory,
            'quests' => $quests,
        ]);
    }

    private function getQuests($userId)
    {
        return Quest::query()
            ->whereDoesntHave('userCompletions', function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->with([
                'steps' => function ($query) use ($userId) {
                    $query->with(['stepCompletions' => function ($q) use ($userId) {
                        $q->where('user_id', $userId);
                    }]);
                },
                'questActivities.reputationScoreCategory',
            ])
            ->get();
    }

    private function getBadgeElements($quests)
    {
        $badgeElementIds = [];

        $quests->each(function ($quest) use (&$badgeElementIds) {
            if ($quest->badge) {
                $badgeElementIds[] = $quest->badge['background_id'] ?? null;
                $badgeElementIds[] = $quest->badge['figure_id'] ?? null;
            }
        });

        $badgeElementIds = array_filter(array_unique($badgeElementIds));
        return BadgeElement::whereIn('id', $badgeElementIds)->get()->keyBy('id');
    }

    private function formatQuests($quests, $userId, $badgeElements)
    {
        return $quests->flatMap(function ($quest) use ($userId, $badgeElements) {
            $isQuestFinished = $quest->steps->every(function ($step) {
                return $step->stepCompletions->isNotEmpty();
            });

            $badgeData = $this->formatBadgeData($quest->badge, $badgeElements);

            return $quest->questActivities->map(function ($activity) use ($quest, $isQuestFinished, $badgeData, $userId) {
                return [
                    'id' => $quest->id,
                    'title' => $quest->name,
                    'description' => $quest->description,
                    'points' => $activity->pivot->weight,
                    'activity_id' => $activity->id,
                    'activity_name' => $activity->name,
                    'badge' => $badgeData,
                    'category' => $this->formatCategoryData($activity->reputationScoreCategory),
                    'finished' => $isQuestFinished,
                    'steps' => $this->formatSteps($quest->steps, $userId),
                ];
            });
        });
    }

    private function formatBadgeData($badgeData, $badgeElements)
    {
        if ($badgeData) {
            $background = $badgeElements->get($badgeData['background_id']);
            $figure = $badgeElements->get($badgeData['figure_id']);

            $badgeData['background'] = $background ? $background->url : null;
            $badgeData['figure'] = $figure ? $figure->url : null;
            $badgeData['figure_position'] = (int)$badgeData['figure_position'];
            $badgeData['text_scale'] = (int)$badgeData['text_scale'];
            $badgeData['text_glow_amount'] = (int)$badgeData['text_glow_amount'];
            $badgeData['figure_scale'] = (int)$badgeData['figure_scale'];

            unset($badgeData['background_id'], $badgeData['figure_id']);
        }

        return $badgeData;
    }

    private function formatCategoryData($category)
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'description' => $category->description,
            'identifier' => $category->identifier,
            'color' => $category->color,
            'weight' => $category->weight,
        ];
    }

    private function formatSteps($steps, $userId)
    {
        return $steps->map(function ($step) use ($userId) {
            $completion = $step->stepCompletions->first();

            $status = 'not_started';
            $isLocked = false;

            if ($completion) {
                $status = $completion->status;
                if ($completion->locked_at && $completion->locked_at->diffInHours(now()) < 24) {
                    $status = 'locked';
                    $isLocked = true;
                }
            }

            $scriptParams = $this->sanitizeScriptParams($step->script_params);

            return [
                'step_id' => $step->id,
                'title' => $step->name,
                'description' => $step->description,
                'script_params' => $scriptParams,
                'status' => $status,
                'locked' => $isLocked,
                'finished' => $status === 'completed',
            ];
        });
    }

    private function sanitizeScriptParams($scriptParams)
    {
        foreach ($scriptParams as &$param) {
            if ($param['layout'] === 'quiz' && isset($param['attributes']['questions'])) {
                foreach ($param['attributes']['questions'] as &$question) {
                    foreach ($question['attributes']['answers'] as &$answer) {
                        unset($answer['attributes']['is_correct']);
                    }
                }
            }
        }

        return $scriptParams;
    }

    public function leaderboard()
    {
        $user = Auth::user();

        // Use the reputationCategoryData from the User model
        $reputationScoreCategory = $user->getReputationCategoryData();

        return Inertia::render('RepScore/Leaderboard', [
            'title' => 'Hall of Fame',
            'reputationScoreCategory' => $reputationScoreCategory,
        ]);
    }

    public function registerAfns(Request $request)
    {
        // Validate the input
        $request->validate([
            'name' => 'required|string|min:8|alpha_dash',
        ]);

        $domainName = $request->input('name');

        $user = Auth::user();

        // Send a POST request to the external API
        $response = Http::post('http://localhost:8888/domains', [
            'domainName' => $domainName,
            'initValues' => [
                [
                    'key' => 'OPERATIONAL',
                    'value' => $user->wallet_address,
                    'valueType' => 'EVM_ADDRESS',
                ],
            ],
        ]);


        $exists = $this->identityService->checkIdentityExists($user->wallet_address);

        if ($exists) $this->identityService->updateHandle($user->wallet_address, $domainName);


        // Check if the API request was successful
        if ($response->successful()) {
            // Update the afns of the currently logged-in user

            $user->afns = $domainName;
            $user->save();
            if ($exists) {
                return redirect()->route('rep.selectRole')->with('success', 'Domain registered successfully.');
            }

            return redirect()->route('rep.generateIdentity')->with('success', 'Domain registered successfully.');
        }

        // If the request failed, return with an error
        return back()->withErrors(['error' => 'Failed to register domain. Please try again later.']);
    }

    public function generateIdentity()
    {
        $user = Auth::user();
        $nodeScriptPath = base_path('node-scripts/mvpw-utilities/utility.js');
        $bigintsJson = exec("node {$nodeScriptPath} generateBigints");
        $bigints = json_decode($bigintsJson, true);
        $ssk1 = $bigints['ssk1'];
        $ssk2 = $bigints['ssk2'];


        $poseidonHash = exec("node {$nodeScriptPath} generatePsk {$ssk1} {$ssk2}");
        $walletHash = exec("node {$nodeScriptPath} generateH0 {$user->wallet_address} {$poseidonHash}");

        $merkleRootTree = $this->identityService->getInitialMerkleRootTree($walletHash);

        return Inertia::render('RepScore/GenerateIdentity', [
            'title' => 'Generate Identity',
            'merkleRootTree' => $merkleRootTree,
            'h0' => $walletHash,  // Wallet hash (h0)
            'psk' => $poseidonHash,  // Poseidon secret key (psk)
            'ssk1' => $ssk1,  // ssk1 - first random bigint
            'ssk2' => $ssk2,  // ssk2 - second random bigint
        ]);
    }

    public function generateIdentityPost(Request $request)
    {

//        $user = Auth::user();
//        $user->profile->update([
//            'profile->profile_address' => $request->input('profile_address'),
//        ]);

        return redirect()->route('rep.selectRole')->with('success', 'Identity generated successfully.');
    }

    public function selectRole()
    {

        $repCat = ReputationScoreCategory::all();
        return Inertia::render('RepScore/SelectRole', [
            'title' => 'Select Preferred Role',
            'cards' => $repCat,
        ]);
    }

    public function setRole(Request $request)
    {
        // Update the role of the currently logged-in user
        if ($request->input('selectedCard')) {
            $user = Auth::user();
            $user->update([
                'profile->preferredRole' => $request->input('selectedCard'),
            ]);

            // Invalidate per-user dashboard cache so UI reflects the new role immediately
            $cacheKey = "dashboard_data_user_{$user->id}";
            Cache::forget($cacheKey);
        }

        return redirect()->route('rep.profile')->with('success', 'Role updated successfully.');
    }

    public function profile()
    {
        $user = Auth::user();

        // Use the reputationCategoryData from the User model
        $reputationScoreCategory = $user->getReputationCategoryData();

        // Get all reputation categories from the User model
        $categories = $user->getReputationCategories();

        return Inertia::render('RepScore/Profile', [
            'title' => 'Reputation Score Profile',
            'reputationScoreCategory' => $reputationScoreCategory,
            'categories' => $categories,
        ]);
    }

    public function profileEdit(Request $request)
    {
        $user = Auth::user();

        $reputationScoreCategory = $this->getReputationCategoryData($user);
        $categories = $this->getAllReputationCategories();
        $sessions = $this->getUserSessions($user, $request);
        $countries = $this->getCountriesWithFlags();

        return Inertia::render('RepScore/Profile/Edit', [
            'title' => 'Edit Profile',
            'reputationScoreCategory' => $reputationScoreCategory,
            'categories' => $categories,
            'sessions' => $sessions,
            'countries' => $countries,
        ]);
    }

    private function getReputationCategoryData($user)
    {
        // Use the reputationCategoryData from the User model
        return $user->getReputationCategoryData(true);
    }

    private function getAllReputationCategories()
    {
        // Get all reputation categories
        return ReputationScoreCategory::all();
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

    public function updateBio(Request $request)
    {
        // Validate the input
        $request->validate([
            'bio' => 'nullable|string|max:500',
        ]);

        // Update the bio of the currently logged-in user
        $user = Auth::user();
        $user->update([
            'profile->bio' => $request->input('bio'),
        ]);

        return redirect()->route('rep.profile')->with('success', 'Bio updated successfully.');
    }

    public function registerProfile(Request $request)
    {
        $response = $this->identityService->registerIdentity($request->payload);

        return $response;
    }

    public function updateUser(Request $request)
    {

        $response = $this->identityService->updateUser($request->address, $request->payload);

        return $response;
    }

    private function getCountriesWithFlags()
    {
        $countries = countries()->map(function ($country) {
            return [
                'name' => $country->get('name.common'),
                'iso' => strtolower($country->get('iso_3166_1_alpha2')),
                'flag' => $country->get('extra.flag'), // Get the flag URL from the package
            ];
        })->values();

        return $countries;
    }


}
