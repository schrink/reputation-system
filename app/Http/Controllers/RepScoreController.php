<?php

namespace App\Http\Controllers;

use App\Models\BadgeElement;
use App\Models\Quest;
use App\Models\ReputationScoreCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;

class RepScoreController extends Controller
{
    public function index()
    {
        return Inertia::render('RepScore/HomePage', [
            'title' => 'Reputation Score',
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
        $reputationScoreCategory = ReputationScoreCategory::find($user->profile['preferredRole']);
        $rgbColor = $this->hexToRgb($reputationScoreCategory->color);
        $reputationScoreCategory->color_rgb = $rgbColor;

        $badgeElementIds = [];

        $quests = Quest::query()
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
            ->get()
            ->each(function ($quest) use (&$badgeElementIds) {
                if ($quest->badge) {
                    $badgeElementIds[] = $quest->badge['background_id'] ?? null;
                    $badgeElementIds[] = $quest->badge['figure_id'] ?? null;
                }
            });

        $badgeElementIds = array_filter(array_unique($badgeElementIds));
        $badgeElements = BadgeElement::whereIn('id', $badgeElementIds)->get()->keyBy('id');

        $quests = $quests->flatMap(function ($quest) use ($userId, $badgeElements) {
            $isQuestFinished = $quest->steps->every(function ($step) {
                return $step->stepCompletions->isNotEmpty();
            });

            $badgeData = $quest->badge;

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

            return $quest->questActivities->map(function ($activity) use ($quest, $isQuestFinished, $badgeData, $userId) {
                return [
                    'id' => $quest->id,
                    'title' => $quest->name,
                    'description' => $quest->description,
                    'points' => $activity->pivot->weight,
                    'activity_id' => $activity->id,
                    'activity_name' => $activity->name,
                    'badge' => $badgeData,
                    'category' => [
                        'id' => $activity->reputationScoreCategory->id,
                        'name' => $activity->reputationScoreCategory->name,
                        'description' => $activity->reputationScoreCategory->description,
                        'identifier' => $activity->reputationScoreCategory->identifier,
                        'color' => $activity->reputationScoreCategory->color,
                        'weight' => $activity->reputationScoreCategory->weight,
                    ],
                    'finished' => $isQuestFinished,
                    'steps' => $quest->steps->map(function ($step) use ($userId) {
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

                        $scriptParams = $step->script_params;
                        foreach ($scriptParams as &$param) {
                            if ($param['layout'] === 'quiz' && isset($param['attributes']['questions'])) {
                                foreach ($param['attributes']['questions'] as &$question) {
                                    foreach ($question['attributes']['answers'] as &$answer) {
                                        unset($answer['attributes']['is_correct']);
                                    }
                                }
                            }
                        }

                        return [
                            'step_id' => $step->id,
                            'title' => $step->name,
                            'description' => $step->description,
                            'script_params' => $scriptParams,
                            'status' => $status,
                            'locked' => $isLocked,
                            'finished' => $status === 'completed',
                        ];
                    }),
                ];
            });
        });

        return Inertia::render('RepScore/Quests', [
            'title' => 'Quests',
            'reputationScoreCategory' => $reputationScoreCategory,
            'quests' => $quests,
        ]);
    }


    public function leaderboard()
    {

        $user = Auth::user();
        $reputationScoreCategory = ReputationScoreCategory::find($user->profile['preferredRole']);
        $rgbColor = $this->hexToRgb($reputationScoreCategory->color);
        $reputationScoreCategory->color_rgb = $rgbColor;

        return Inertia::render('RepScore/Leaderboard', [
            'title' => 'Hall of Fame',
            'reputationScoreCategory' => $reputationScoreCategory
        ]);
    }

    public function registerAfns(Request $request)
    {
        // Validate the input
        $request->validate([
            'name' => 'required|string|min:8|alpha_dash', // Add your custom validation
        ]);

        $domainName = $request->input('name');

        // Send a POST request to the external API
        $response = Http::post('http://localhost:8888/domains', [
            'domainName' => $domainName,
            'initValues' => [
                [
                    'key' => 'PRIME_ADDRESS',
                    'value' => '0x11e6c90a5923713af5786963dee0fdffd830ca7e0c86a041d9e5833e91d1cab4c2ac9d0019707c5347e9d4b95f8525486542f6e178bc227b1d',
                    'valueType' => 'BLAKE2B_ADDRESS'
                ]
            ]
        ]);

        // Check if the API request was successful
        if ($response->successful()) {
            // Update the name of the currently logged-in user
            $user = Auth::user();
            $user->afns = $domainName;
            $user->save();

            return redirect()->route('rep.selectRole')->with('success', 'Domain registered successfully.');
        }

        // If the request failed, return with an error
        return back()->withErrors(['api_error' => 'Failed to register domain. Please try again later.']);
    }

    public function selectRole()
    {

        $repCat = $this->getRepCat();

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

        }

        return redirect()->route('rep.profile')->with('success', 'Role updated successfully.');
    }


    private function hexToRgb($hex)
    {
        // Remove the hash symbol if present
        $hex = str_replace('#', '', $hex);

        // Convert 3-character hex to 6-character hex
        if (strlen($hex) === 3) {
            $hex = str_repeat(substr($hex, 0, 1), 2) .
                str_repeat(substr($hex, 1, 1), 2) .
                str_repeat(substr($hex, 2, 1), 2);
        }

        // Extract the RGB values
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        // Return as a string in the format 'R, G, B'
        return "$r, $g, $b";
    }

    public function profile()
    {
        $user = Auth::user();

        $reputationScoreCategory = ReputationScoreCategory::find($user->profile['preferredRole']);

        $media = $reputationScoreCategory->getFirstMedia('avatar');

        $rgbColor = $this->hexToRgb($reputationScoreCategory->color);

        $reputationScoreCategory->color_rgb = $rgbColor;
        $reputationScoreCategory->avatar = $media ? $media->getUrl() : null;

        return Inertia::render('RepScore/Profile', [
            'title' => 'Reputation Score Profile',
            'reputationScoreCategory' => $reputationScoreCategory,
            'categories' => $this->getRepCat(),
        ]);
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

    /**
     * @return \Illuminate\Database\Eloquent\Collection|\Illuminate\Support\Collection
     */
    public function getRepCat(): \Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection
    {
        $repCat = ReputationScoreCategory::all()->map(function ($category) {
            // Fetch the media named 'avatar' for each category
            $media = $category->getFirstMedia('avatar');

            $rgbColor = $this->hexToRgb($category->color);

            return [
                'id' => $category->id,
                'name' => $category->name,
                'description' => $category->description,
                'color' => $category->color,
                'color_rgb' => $rgbColor,
                'avatar' => $media ? $media->getUrl() : null, // If media exists, return its URL
            ];
        });
        return $repCat;
    }
}
