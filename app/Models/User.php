<?php

namespace App\Models;

use App\Jobs\RefreshReputationScores;
use App\Jobs\RefreshSingleUserScore;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Jijunair\LaravelReferral\Traits\Referrable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Nova\Auth\Impersonatable;
use Laravel\Passport\HasApiTokens;
use Overtrue\LaravelFollow\Traits\Followable;
use Overtrue\LaravelFollow\Traits\Follower;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens,
        HasFactory,
        HasProfilePhoto,
        Notifiable,
        TwoFactorAuthenticatable,
        HasRoles,
        Impersonatable,
        Follower,
        Followable,
        Referrable;

    protected $fillable = [
        'name', 'email', 'profile', 'profile->preferredRole', 'profile->profile_address', 'profile->bio',
        'wallet_address', 'afns', 'email_verified_at', 'password', 'affiliated_entity', 'discord_username',
        'social_media_handles', 'builder', 'spo', 'developer', 'community', 'running_project', 'testnet_ticker', 
        'longest_streak', 'last_streak_claim_date', 'last_milestone_awarded_streak_count',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_recovery_codes', 'two_factor_secret',
    ];

    protected $appends = [
        'profile_photo_url', 'formatted_address'
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'two_factor_confirmed_at' => 'datetime',
        'has_completed_profile' => 'boolean',
        'last_login_at' => 'datetime',
        'last_streak_claim_date' => 'datetime',
        'last_milestone_awarded_streak_count' => 'integer',
        'password' => 'hashed',
        'profile' => 'array',
    ];

    public function isSuperAdmin()
    {
        return $this->hasRole('super-admin');
    }

    public function isAdmin()
    {
        return $this->hasRole('admin');
    }

    public function faucetRequests()
    {
        return $this->hasMany(FaucetRequest::class);
    }

    public function delegationRequests()
    {
        return $this->hasMany(DelegationRequest::class);
    }

    public function spos()
    {
        return $this->hasMany(Spo::class);
    }

    public function socialAccounts()
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function getFormattedAddressAttribute()
    {
        return substr($this->wallet_address, 0, 6) . '...' . substr($this->wallet_address, -4);
    }

    /**
     * Fetch and cache reputation scores for all users.
     */
    public static function getAllReputationScores()
    {
        $cacheKey = 'reputation_scores_all_users';
        $data = Cache::get($cacheKey);

        if ($data) {
            $scores = $data['scores'];
            $lastUpdated = $data['last_updated'];

            // If data is older than 1 hour, dispatch a refresh job
            if (Carbon::now()->subHours(1)->gt($lastUpdated)) {
                RefreshReputationScores::dispatch()->onQueue('scores');
            }

            return $scores;
        }

        // Cache is missing, dispatch a job and return default scores
        RefreshReputationScores::dispatch()->onQueue('scores');
        $users = User::whereNotNull('afns')->get();
        $defaultScores = [1 => 1, 2 => 1, 3 => 1];
        return $users->mapWithKeys(function ($user) use ($defaultScores) {
            return [$user->id => $defaultScores];
        })->toArray();
    }

    /**
     * Fetch scores for a single user from the external API.
     */
    public static function fetchScoresForSingleUser($walletAddress)
    {
        $response = Http::withHeaders([
            'X-API-KEY' => config('services.mvp.api_key'),
            'Content-Type' => 'application/json',
        ])->get(config('services.mvp.base_url') . '/score/' . $walletAddress);

        if ($response->failed()) {
            Log::error('Failed to fetch reputation scores', ['address' => $walletAddress, 'response' => $response->body()]);
            return null;
        }

        $responseData = $response->json(); // Decode the JSON response
        $scores = array_map(fn($scoreItem) => $scoreItem['score'], $responseData['scores'] ?? []);
        Log::info("Fetched reputation scores: address {$walletAddress}, scores: " . implode(', ', $scores));

        $apiScores = $response->json()['scores'] ?? [];
        $scores = [1 => 1, 2 => 1, 3 => 1]; // Default scores

        foreach (array_slice($apiScores, 0, 3) as $apiScore) {
            $categoryIdentifier = $apiScore['category']['id'];
            $category = ReputationScoreCategory::where('identifier', $categoryIdentifier)->first();
            if ($category) {
                $scores[$category->id] = $apiScore['score'];
            }
        }

        return $scores;
    }

    /**
     * Get reputation scores for this user from cache.
     * If a refresh is needed, dispatch a job but return cached/default scores now.
     */
    /**
     * Get reputation scores for this user from cache.
     * Updates scores only if missing from cache or outdated compared to QuestUserCompletion.
     */
    public function getReputationScores($refresh = false)
    {
        $cacheKey = 'reputation_scores_all_users';
        $allScores = self::getAllReputationScores();
        $scores = $allScores[$this->id] ?? [1 => 1, 2 => 1, 3 => 1];

        if ($refresh) {
            // Check if scores exist in cache and when they were last updated
            $data = Cache::get($cacheKey, ['scores' => [], 'last_updated' => Carbon::now()]);
            $lastUpdated = $data['last_updated'];
            $hasScoresInCache = isset($data['scores'][$this->id]);

            // Get the most recent QuestUserCompletion timestamp for this user
            $latestCompletion = QuestUserCompletion::where('user_id', $this->id)
                ->latest('completed_at')
                ->value('completed_at');

            // Update scores if: no scores in cache OR cache is older than latest completion
            $shouldUpdate = !$hasScoresInCache || ($latestCompletion && $lastUpdated->lt($latestCompletion));

            if ($shouldUpdate) {
                Log::info('Refreshing reputation score for user ' . $this->id . ' due to missing cache or outdated data');
                $freshScores = self::fetchScoresForSingleUser($this->wallet_address);

                if ($freshScores !== null) {
                    $data['scores'][$this->id] = $freshScores;
                    $data['last_updated'] = Carbon::now();
                    Cache::put($cacheKey, $data, 60 * 60); // Cache for 1 hour
                    $scores = $freshScores; // Return the fresh scores
                }
            } else {
                Log::info('No refresh needed for user ' . $this->id . ' - cache is up-to-date');
            }
        }

        return $scores;
    }

    /**
     * Check if the user's score changed recently.
     */
    public function scoreChangedRecently()
    {
        return QuestUserCompletion::where('user_id', $this->id)
            ->where('completed_at', '>=', Carbon::now()->subMinutes(60))
            ->exists();
    }

    public function preferredRole()
    {
        return $this->belongsTo(ReputationScoreCategory::class, 'profile->preferredRole', 'id');
    }

    public function updateLoginStreak()
    {
        $today = Carbon::today();

        if ($this->last_login_date) {
            $lastLogin = Carbon::parse($this->last_login_date);
            if ($lastLogin->isYesterday()) {
                $this->login_streak += 1;
            } elseif (!$lastLogin->isToday()) {
                $this->login_streak = 1;
            }
        } else {
            $this->login_streak = 1;
        }

        $this->last_login_date = $today->toDateString();
        $this->save();
    }

    public function hasCompletedQuest($questId)
    {
        return $this->completedQuests()
            ->where('quests.id', $questId)
            ->exists();
    }

    public function completedQuests()
    {
        return $this->belongsToMany(Quest::class, 'quest_user_completions', 'user_id', 'quest_id')
            ->whereNotNull('completed_at');
    }
}
