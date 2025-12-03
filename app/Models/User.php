<?php

namespace App\Models;

use App\Jobs\RefreshReputationScores;
use App\Jobs\RefreshSingleUserScore;
use App\Services\LocalReputationScoreService;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Jijunair\LaravelReferral\Traits\Referrable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Nova\Auth\Impersonatable;
use Laravel\Passport\HasApiTokens;
use Overtrue\LaravelFollow\Traits\Followable;
use Overtrue\LaravelFollow\Traits\Follower;
use Spatie\Permission\Traits\HasRoles;
use App\Models\UserStreakEvent;
use App\Models\QuestActivityLog;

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
        'name', 'email', 'profile', 'profile->preferredRole','profile->preferredGender', 'profile->profile_address', 'profile->bio',
        'wallet_address', 'afns', 'email_verified_at', 'password', 'affiliated_entity', 'discord_username',
        'social_media_handles', 'builder', 'spo', 'developer', 'community', 'running_project', 'testnet_ticker', 
        'longest_streak', 'last_streak_claim_date', 'last_milestone_awarded_streak_count',
        'total_score', 'scores_cached_at', 'account_type',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_recovery_codes', 'two_factor_secret',
    ];

    protected $appends = [
        'profile_photo_url', 'formatted_address', 'account_type', 'password_set'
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
        'banned_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        // Auto-update account_type when wallet_address or email changes
        static::saving(function ($user) {
            $user->updateAccountType();
        });
    }

    /**
     * Update account_type based on current user data
     */
    public function updateAccountType()
    {
        if ($this->hasFullWalletAccess()) {
            $this->account_type = 'wallet';
        } elseif ($this->isSocialOnlyUser()) {
            $this->account_type = 'social';
        } else {
            $this->account_type = 'incomplete';
        }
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
        if (is_null($this->wallet_address)) {
            return 'Not connected';
        }
        return substr($this->wallet_address, 0, 6) . '...' . substr($this->wallet_address, -4);
    }

    public function getAfnsAttribute($value)
    {
        if ($this->resolveAccountType() === 'social' && is_null($value)) {
            $nameParts = explode(' ', $this->name);
            $firstName = $nameParts[0];
            return strtolower($firstName) . '-unreg';
        }
        return $value;
    }

    public function getWalletAddressAttribute($value)
    {
        if ($this->resolveAccountType() === 'social' && is_null($value)) {
            return 'Not connected';
        }
        return $value;
    }

    public function getAccountTypeAttribute()
    {
        return $this->resolveAccountType();
    }

    public function getPasswordSetAttribute(): bool
    {
        return !empty($this->getRawOriginal('password'));
    }

    /**
     * Get reputation scores for all users calculated locally.
     */
    public static function getAllReputationScores()
    {
        $localScoreService = app(LocalReputationScoreService::class);
        
        // Get scores calculated locally from QuestActivityLog data
        $allScores = $localScoreService->getAllUserScores();
        
        // Ensure all users have scores (add default scores for users without activity logs)
        $users = User::whereNotNull('afns')->get();
        $defaultScores = $localScoreService->getDefaultScores();
        
        foreach ($users as $user) {
            if (!isset($allScores[$user->id])) {
                $allScores[$user->id] = $defaultScores;
            }
        }
        
        // Log::info('Retrieved reputation scores locally for ' . count($allScores) . ' users');
        
        return $allScores;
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
        // Log::info("Fetched reputation scores: address {$walletAddress}, scores: " . implode(', ', $scores));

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
     * Get reputation scores for this user calculated locally.
     * Optionally force refresh from local data.
     */
    public function getReputationScores($refresh = false)
    {
        $localScoreService = app(LocalReputationScoreService::class);
        
        // If refresh is requested or scores need updating, force recalculation
        if ($refresh || $localScoreService->shouldRefreshUserScores($this->id)) {
            $scores = $localScoreService->getUserScores($this->id, true); // Force refresh
        } else {
            // Get cached scores
            $scores = $localScoreService->getUserScores($this->id, false);
        }
        
        // Fallback to default scores if user has no activity logs
        if (empty($scores)) {
            $scores = $localScoreService->getDefaultScores();
            // Log::info('Using default scores for user ' . $this->id . ' - no activity logs found');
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
        $now = Carbon::now();
        $previousStreak = (int)($this->login_streak ?? 0);
        $previousLastLoginDate = $this->last_login_date ? Carbon::parse($this->last_login_date)->toDateString() : null;
        $lastLoginAt = $this->last_login_at ? Carbon::parse($this->last_login_at) : null;

        if ($this->last_login_date) {
            $lastLogin = Carbon::parse($this->last_login_date);
            $daysSinceLastLogin = $lastLogin->diffInDays($today);
            
            if ($lastLogin->isToday()) {
                // Already logged in today, don't change streak
                UserStreakEvent::create([
                    'user_id' => $this->id,
                    'event_type' => 'noop_same_day',
                    'previous_streak' => $previousStreak,
                    'new_streak' => $previousStreak,
                    'previous_last_login_date' => $previousLastLoginDate,
                    'new_last_login_date' => $today->toDateString(),
                    'reason' => 'login same day',
                    'app_timezone' => config('app.timezone'),
                    'client_timezone_offset_minutes' => session('client_tz_offset_minutes'),
                    'client_local_date' => session('client_local_date'),
                    'source' => 'listener',
                ]);
                // Do not return; proceed to update timestamps for accuracy
            } elseif ($lastLogin->isYesterday()) {
                // Consecutive day - increment streak
                $this->login_streak += 1;
                UserStreakEvent::create([
                    'user_id' => $this->id,
                    'event_type' => 'increment',
                    'previous_streak' => $previousStreak,
                    'new_streak' => $this->login_streak,
                    'previous_last_login_date' => $previousLastLoginDate,
                    'new_last_login_date' => $today->toDateString(),
                    'reason' => 'consecutive day',
                    'app_timezone' => config('app.timezone'),
                    'client_timezone_offset_minutes' => session('client_tz_offset_minutes'),
                    'client_local_date' => session('client_local_date'),
                    'source' => 'listener',
                ]);
            } elseif (!is_null($lastLoginAt) && $lastLoginAt->diffInHours($now) <= 36) {
                // Lenient window: within 36 hours since last login counts as consecutive
                $this->login_streak += 1;
                UserStreakEvent::create([
                    'user_id' => $this->id,
                    'event_type' => 'increment',
                    'previous_streak' => $previousStreak,
                    'new_streak' => $this->login_streak,
                    'previous_last_login_date' => $previousLastLoginDate,
                    'new_last_login_date' => $today->toDateString(),
                    'reason' => 'within 36h window',
                    'app_timezone' => config('app.timezone'),
                    'client_timezone_offset_minutes' => session('client_tz_offset_minutes'),
                    'client_local_date' => session('client_local_date'),
                    'source' => 'listener',
                ]);
            } elseif ($daysSinceLastLogin >= 2) {
                // Missed 2+ days - reset to 1 (fresh start)
                $this->login_streak = 1;
                UserStreakEvent::create([
                    'user_id' => $this->id,
                    'event_type' => 'reset',
                    'previous_streak' => $previousStreak,
                    'new_streak' => $this->login_streak,
                    'previous_last_login_date' => $previousLastLoginDate,
                    'new_last_login_date' => $today->toDateString(),
                    'reason' => "missed {$daysSinceLastLogin} days",
                    'app_timezone' => config('app.timezone'),
                    'client_timezone_offset_minutes' => session('client_tz_offset_minutes'),
                    'client_local_date' => session('client_local_date'),
                    'source' => 'listener',
                ]);
            } else {
                // Fallback for edge cases - start fresh
                $this->login_streak = 1;
                UserStreakEvent::create([
                    'user_id' => $this->id,
                    'event_type' => 'reset',
                    'previous_streak' => $previousStreak,
                    'new_streak' => $this->login_streak,
                    'previous_last_login_date' => $previousLastLoginDate,
                    'new_last_login_date' => $today->toDateString(),
                    'reason' => 'edge case fallback',
                    'app_timezone' => config('app.timezone'),
                    'client_timezone_offset_minutes' => session('client_tz_offset_minutes'),
                    'client_local_date' => session('client_local_date'),
                    'source' => 'listener',
                ]);
            }
        } else {
            // First time login
            $this->login_streak = 1;
            UserStreakEvent::create([
                'user_id' => $this->id,
                'event_type' => 'increment',
                'previous_streak' => 0,
                'new_streak' => $this->login_streak,
                'previous_last_login_date' => null,
                'new_last_login_date' => $today->toDateString(),
                'reason' => 'first login',
                'app_timezone' => config('app.timezone'),
                'client_timezone_offset_minutes' => session('client_tz_offset_minutes'),
                'client_local_date' => session('client_local_date'),
                'source' => 'listener',
            ]);
        }

        $this->last_login_date = $today->toDateString();
        if (Schema::hasColumn('users', 'last_login_at')) {
            $this->last_login_at = $now;
        }
        $this->save();
    }

    /**
     * Calculate and return Repdrop leaderboards/rank information for a given user, month, and category.
     *
     * Returns:
     *   - monthly_category_rank: The user's rank within a category for the specified month ('datePeriod').
     *   - all_time_category_rank: The user's all-time rank within a category.
     *   - all_time_category_total_users: Total number of users with points in the given category (all-time).
     *
     * @param int    $userId      ID of the user
     * @param string $datePeriod  Month in 'YYYY-MM' format (e.g. '2025-10')
     * @param int    $categoryId  Category ID (e.g. 1 for 'citizen')
     *
     * The corresponding API endpoint is consumed by the frontend to display profile leaderboard info.
     * See: ProfileController@getProfilePageRepdropRankInfo (used by /api/rank-info)
     */
    public function getRepdropRanks($userId, $datePeriod, $categoryId){
        // 1) All-time rank in category (activity_id IS NULL, date_period IS NULL, category_id = ?)
        $allTimeCategoryRank = null;
        $allTimeTotalUsers = 0;

        // Fetch points for the given user in this category (all-time)
        // This is used as the baseline to determine rank
        $allTimeRow = DB::table('points_by_filter_entries as p')
            ->whereNull('p.activity_id')
            ->whereNull('p.date_period')
            ->where('p.category_id', $categoryId)
            ->where('p.user_id', $userId)
            ->join('users', 'users.id', '=', 'p.user_id')
            ->whereNull('users.banned_at')
            ->whereNotNull('users.afns')
            ->whereNotNull('users.profile->preferredRole')
            ->whereNotNull('users.profile->profile_address')
            ->select('p.points')
            ->first();

        $allTimePoints = $allTimeRow->points ?? 0;

        if ($allTimePoints > 0) {
            // Total users in this category with any points (same filters)
            $allTimeTotalUsers = DB::table('points_by_filter_entries as p')
                ->where('p.points', '>', 0)
                ->whereNull('p.activity_id')
                ->whereNull('p.date_period')
                ->where('p.category_id', $categoryId)
                ->join('users', 'users.id', '=', 'p.user_id')
                ->whereNull('users.banned_at')
                ->whereNotNull('users.afns')
                ->whereNotNull('users.profile->preferredRole')
                ->whereNotNull('users.profile->profile_address')
                ->count();

            // Rank = number of users with strictly greater points + 1
            $allTimeCategoryRank = DB::table('points_by_filter_entries as p')
                ->where('p.points', '>', 0)
                ->whereNull('p.activity_id')
                ->whereNull('p.date_period')
                ->where('p.category_id', $categoryId)
                ->where('p.points', '>', $allTimePoints)
                ->join('users', 'users.id', '=', 'p.user_id')
                ->whereNull('users.banned_at')
                ->whereNotNull('users.afns')
                ->whereNotNull('users.profile->preferredRole')
                ->whereNotNull('users.profile->profile_address')
                ->count() + 1;
        }

        // 2) Monthly rank in category for provided month (activity_id IS NULL, date_period = month, category_id = ?)
        $monthlyCategoryRank = null;
        if (!empty($datePeriod)) {
            $monthlyRow = DB::table('points_by_filter_entries as p')
                ->whereNull('p.activity_id')
                ->where('p.date_period', $datePeriod)
                ->where('p.category_id', $categoryId)
                ->where('p.user_id', $userId)
                ->join('users', 'users.id', '=', 'p.user_id')
                ->whereNull('users.banned_at')
                ->whereNotNull('users.afns')
                ->whereNotNull('users.profile->preferredRole')
                ->whereNotNull('users.profile->profile_address')
                ->select('p.points')
                ->first();

            if ($monthlyRow) {
                $monthlyPoints = $monthlyRow->points;
                $monthlyCategoryRank = DB::table('points_by_filter_entries as p')
                    ->where('p.points', '>', 0)
                    ->whereNull('p.activity_id')
                    ->where('p.date_period', $datePeriod)
                    ->where('p.category_id', $categoryId)
                    ->where('p.points', '>', $monthlyPoints)
                    ->join('users', 'users.id', '=', 'p.user_id')
                    ->whereNull('users.banned_at')
                    ->whereNotNull('users.afns')
                    ->whereNotNull('users.profile->preferredRole')
                    ->whereNotNull('users.profile->profile_address')
                    ->count() + 1;
            }
        }

        // Do not change format or keys for this array, used on profile as component
        return [
            'monthly_category_rank' => $monthlyCategoryRank,
            'all_time_category_rank' => $allTimeCategoryRank,
            'all_time_category_total_users' => $allTimeTotalUsers,
        ];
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

    /**
     * Helper methods for distinguishing user types
     */
    public function isSocialOnlyUser(): bool
    {
        return is_null($this->getRawOriginal('wallet_address')) && !is_null($this->email);
    }

    public function hasFullWalletAccess(): bool
    {
        return !is_null($this->getRawOriginal('wallet_address')) && !is_null($this->email);
    }

    public function resolveAccountType(): string
    {
        if ($this->hasFullWalletAccess()) {
            return 'wallet';
        }
        if ($this->isSocialOnlyUser()) {
            return 'social';
        }

        return 'incomplete';
    }

    public function isBanned(): bool
    {
        return !is_null($this->banned_at);
    }

    public function scopeNotBanned($query)
    {
        return $query->whereNull('banned_at');
    }

    public function questActivityLogs()
    {
        return $this->hasMany(QuestActivityLog::class);
    }

    public function referralPointsEarned(){
        // get all quests related to referrals
        $referralQuestIds = Quest::where('name', 'LIKE', 'Invite % Friends to the Reputation System')
            ->get()->pluck('id');

        return $this->questActivityLogs()
            ->whereIn('quest_id', $referralQuestIds)
            ->sum('points');
    }

    public function getPreferredGender(): string
    {
        return $this->profile['preferredGender'] ?? 'masculine';
    }
}
