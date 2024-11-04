<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\ReputationScoreCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Laravel\Jetstream\Agent;


class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $scores = $user->getReputationScores(true);


        return Inertia::render('RepScore/Profile', [
            'title' => 'Reputation Score Profile',
            'scores' => $scores,
        ]);
    }


    public function otherProfile(Request $request)
    {
        $user = User::find($request->id);
        $scores = $user->getReputationScores(true);
        return Inertia::render('RepScore/Profile', [
            'title' => 'Reputation Score Profile',
            'user' => $user,
            'scores' => $scores,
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
}
