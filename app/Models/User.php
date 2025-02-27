<?php

namespace App\Models;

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
use Laravel\Sanctum\HasApiTokens;
use Overtrue\LaravelFollow\Traits\Followable;
use Overtrue\LaravelFollow\Traits\Follower;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;
    use HasRoles;
    use Impersonatable;
    use Follower;
    use Followable;
    use Referrable;

    protected $fillable = [
        'name', 'email', 'profile', 'profile->preferredRole', 'profile->profile_address', 'profile->bio',
        'wallet_address', 'afns', 'email_verified_at', 'password', 'affiliated_entity', 'discord_username',
        'social_media_handles', 'builder', 'spo', 'developer', 'community', 'running_project', 'testnet_ticker',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_recovery_codes', 'two_factor_secret',
    ];

    protected $appends = [
        'profile_photo_url', 'formatted_address'
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'profile' => 'array',
        ];
    }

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
    public static function getAllReputationScores($refresh = false)
    {
        $cacheKey = 'reputation_scores_all_users';

        if ($refresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 60 * 60, function () {
            $users = User::whereNotNull('afns')->get();
            $scoresByUser = [];
            foreach ($users as $user) {
                $scoresByUser[$user->id] = self::fetchScoresForSingleUser($user->wallet_address);
            }
            return $scoresByUser;
        });
    }

    /**
     * Fetch scores for a single user from the external API.
     */
    private static function fetchScoresForSingleUser($walletAddress)
    {
        $startTime = microtime(true) * 1000; // Start measuring time

        $response = Http::withHeaders([
            'X-API-KEY' => config('services.mvp.api_key'),
            'Content-Type' => 'application/json',
        ])->get(config('services.mvp.base_url') . '/score/' . $walletAddress);

        
        $endTime = microtime(true) * 1000; // End measuring time and calculate the duration
        $executionTime = round($endTime - $startTime, 2);

        // Log the execution time
        Log::info('fetchScoresFromExternalAPI executed - ', [
            'wallet_address' => $this->wallet_address,
            'excecution_time_in_ms' => $executionTime,
        ]);

        
        if ($response->failed()) {
            Log::error('Failed to fetch reputation scores', ['address' => $walletAddress, 'response' => $response->body()]);
            return null;
        }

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
     * Get reputation scores for a single user, with refresh option.
     */
    public function getReputationScores($refresh = false)
    {
        $allScores = self::getAllReputationScores($refresh && $this->scoreChangedRecently());

        if (!isset($allScores[$this->id]) || $refresh) {
            $scores = self::fetchScoresForSingleUser($this->wallet_address);
            if ($scores) {
                $allScores[$this->id] = $scores;
                Cache::put('reputation_scores_all_users', $allScores, 60 * 60);
            }
            return $scores;
        }

        return $allScores[$this->id] ?? null;
    }

    /**
     * Check if the user’s score changed recently.
     */
    private function scoreChangedRecently()
    {
        return QuestUserCompletion::where('user_id', $this->id)
            ->where('completed_at', '>=', Carbon::now()->subMinutes(5))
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
