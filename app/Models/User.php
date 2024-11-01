<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Nova\Auth\Impersonatable;
use Laravel\Sanctum\HasApiTokens;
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


    // Fetch reputation scores, with an option to refetch from the external API
    public function getReputationScores($refresh = false)
    {
        if ($refresh) {
            $scores = $this->fetchScoresFromExternalAPI();
            Cache::put("user_{$this->id}_reputation_scores", $scores, 60 * 60);
            return $scores;
        }

        // Return cached scores, or fetch if they don't exist
        return Cache::remember("user_{$this->id}_reputation_scores", 60 * 60, function () {
            return $this->fetchScoresFromExternalAPI();
        });
    }

    // Use cached or refreshed scores to update reputation category data
    public function updateReputationCategoryData($refreshScores = false)
    {
        $newScores = $this->getReputationScores($refreshScores);
        $categoryData = Cache::get("user_{$this->id}_reputation_category");

        // Update if category data is not cached or if scores are refreshed
        if (!$categoryData || $refreshScores) {
            $category = $this->determineCategory($newScores);

            if (!$category) {
                Log::error("Category not found during update for user ID: {$this->id}");
                return null;
            }

            $categoryId = $category->id;
            $scoreInCategory = $newScores[$categoryId];
            $avatar = $this->getAvatarForCategory($categoryId, $scoreInCategory);
            $rgbColor = $this->hexToRgb($category->color);

            $categoryData = [
                'id' => $categoryId,
                'name' => $category->name,
                'description' => $category->description,
                'color' => $category->color,
                'color_rgb' => $rgbColor,
                'avatar' => $avatar,
            ];

            // Cache the category data
            Cache::put("user_{$this->id}_reputation_category", $categoryData, 60 * 60);
        }

        return $categoryData;
    }

    // Retrieve category data, optionally refreshing scores
    public function getReputationCategoryData($refreshScores = false)
    {
        // Directly return the category data from cache, refreshing if needed
        return $this->updateReputationCategoryData($refreshScores);
    }

    private function fetchScoresFromExternalAPI()
    {
        // Fetch scores from the external API
        return [
            1 => rand(10, 100) / 10,
            2 => rand(10, 100) / 10,
            3 => rand(10, 100) / 10,
            4 => rand(10, 100) / 10,
        ];
    }

    private function determineCategory($scores)
    {
        $maxScoreCategory = array_keys($scores, max($scores))[0];
        $maxScoreCategoryId = (int)$maxScoreCategory;
        Log::info("Max score category ID: $maxScoreCategoryId");
        $category = ReputationScoreCategory::find($maxScoreCategoryId);

        if (!$category) {
            Log::error("Category not found for ID: $maxScoreCategoryId");
        }

        return $category;
    }

    private function getAvatarForCategory($categoryId, $score)
    {
        $avatarRange = $this->getAvatarRange($score);
        $category = ReputationScoreCategory::find($categoryId);

        if (!$category) {
            Log::error("Category not found for avatar retrieval, ID: $categoryId");
            return null;
        }

        $media = $category->getMedia('avatar')->where('custom_properties.range', $avatarRange)->first();

        if (!$media) {
            $media = $category->getMedia('avatar')->first();
        }

        if (!$media) {
            Log::error("Media not found for category ID: $categoryId with range: $avatarRange");
            return null;
        }

        return $media->getUrl();
    }

    private function getAvatarRange($score)
    {
        if ($score <= 2) return '1-2';
        if ($score <= 4) return '3-4';
        if ($score <= 6) return '5-6';
        if ($score <= 8) return '7-8';
        return '9-10';
    }

    public function getReputationCategories()
    {
        return Cache::rememberForever('reputationCategories', function () {
            return ReputationScoreCategory::all()->map(function ($category) {
                $media = $category->getFirstMedia('avatar');
                $rgbColor = $this->hexToRgb($category->color);

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'description' => $category->description,
                    'color' => $category->color,
                    'color_rgb' => $rgbColor,
                    'avatar' => $media ? $media->getUrl() : null,
                ];
            });
        });
    }

    private function hexToRgb($hex)
    {
        $hex = str_replace('#', '', $hex);

        if (strlen($hex) === 3) {
            $hex = str_repeat(substr($hex, 0, 1), 2) .
                str_repeat(substr($hex, 1, 1), 2) .
                str_repeat(substr($hex, 2, 1), 2);
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return "$r, $g, $b";
    }
}
