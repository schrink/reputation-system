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

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'profile',
        'profile->preferredRole',
        'profile->profile_address',
        'profile->bio',
        'wallet_address',
        'afns',
        'email_verified_at',
        'password',
        'affiliated_entity',
        'discord_username',
        'social_media_handles',
        'builder',
        'spo',
        'developer',
        'community',
        'running_project',
        'testnet_ticker',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
        'formatted_address'
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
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

    public function getReputationScores($refresh = false)
    {
        if ($refresh) {
            $scores = $this->fetchScoresFromExternalAPI();
            Cache::put("user_{$this->id}_reputation_scores", $scores, 60 * 60);
            return $scores;
        }

        return Cache::remember("user_{$this->id}_reputation_scores", 60 * 60, function () {
            return $this->fetchScoresFromExternalAPI();
        });
    }

    private function fetchScoresFromExternalAPI()
    {
        $startTime = microtime(true) * 1000; // Start measuring time

        $response = Http::withHeaders([
            'X-API-KEY' => config('services.mvp.api_key'),
            'Content-Type' => 'application/json',
        ])->get(config('services.mvp.base_url') . '/score/' . $this->wallet_address);

        
        $endTime = microtime(true) * 1000; // End measuring time and calculate the duration
        $executionTime = round($endTime - $startTime, 2);

        // Log the execution time
        Log::info('fetchScoresFromExternalAPI executed - ', [
            'wallet_address' => $this->wallet_address,
            'excecution_time_in_ms' => $executionTime,
        ]);

        
        if ($response->failed()) {
            Log::error('Failed to fetch reputation scores from external API', ['response' => $response->body()]);
            return null;
        }

        $apiScores = $response->json()['scores'];

        $scores = [
            1 => 4.3,
            2 => 2.22,
            3 => 1.80,
            // Other scores here as needed
        ];

        foreach (array_slice($apiScores, 0, 3) as $apiScore) {
            $categoryIdentifier = $apiScore['category']['id'];
            $category = ReputationScoreCategory::where('identifier', $categoryIdentifier)->first();

            if ($category) {
                $scores[$category->id] = $apiScore['score'];
            } else {
                Log::error("Category not found for identifier: $categoryIdentifier");
            }
        }

        return $scores;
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
                // Increment the streak if last login was yesterday
                $this->login_streak += 1;
            } elseif (!$lastLogin->isToday()) {
                // Reset streak if last login wasn't today or yesterday
                $this->login_streak = 1;
            }
        } else {
            // First login
            $this->login_streak = 1;
        }

        // Update the last login date
        $this->last_login_date = $today->toDateString();
        $this->save();
    }

    public function hasCompletedQuest($questId)
    {
        return $this->completedQuests()
            ->where('quests.id', $questId) // Dodato ime tabele
            ->exists();
    }

    public function completedQuests()
    {
        return $this->belongsToMany(Quest::class, 'quest_user_completions', 'user_id', 'quest_id')
            ->whereNotNull('completed_at');
    }
}
