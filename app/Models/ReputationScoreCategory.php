<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReputationScoreCategory extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    public $appends = ['avatar', 'color_rgb'];

    protected $fillable = ['name', 'description', 'color', 'metadata', 'apex_user_id', 'partner_id', 'identifier'];

    protected $casts = [
        'metadata' => 'json',
        'apex_user_id' => 'string',
    ];

    protected static function booted()
    {
        static::saving(function ($category) {
            // If partner_id is set, fetch the partner's apex_user_id
            if ($category->partner_id) {
                $partner = Partner::find($category->partner_id);
                if ($partner) {
                    $category->apex_user_id = $partner->apex_user_id;
                }
            }

            // If partner_id is removed, clear the apex_user_id
            if ($category->isDirty('partner_id') && is_null($category->partner_id)) {
                $category->apex_user_id = null;
            }
        });

        static::saved(function ($category) {
            Cache::forget('rep_score_categories');

            // Run the Artisan command to generate category colors
           // Artisan::call('generate:category-colors');

            // Sync with MVP API if this is a Partner category
            if ($category->apex_user_id) {
                app(\App\Services\IdentityService::class)->syncReputationScoreCategory($category);
            }
        });

        static::deleted(function () {
            Cache::forget('rep_score_categories');

            // Run the Artisan command to generate category colors
         //   Artisan::call('generate:category-colors');
        });
    }

    public function quests()
    {
        return $this->hasMany(Quest::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(QuestActivityLog::class);
    }

    public function questActivities()
    {
        return $this->hasMany(QuestActivity::class);
    }

    /**
     * Get the avatar URL for a specific score range, including all size conversions.
     * This method returns an array of URLs for each registered conversion size.
     *
     * @param string $range
     * @return array|null
     */
    public function getAvatarConversionUrls($range = null)
    {
        $conversions = ['30px', '40px', '146px', '180px', '240px', '400px', '422px'];
        $urls = [];

        // Check for media in the specified range collection; if not found, use the default avatar collection
        $media = $range ? $this->getFirstMedia("avatar_{$range}") : $this->getFirstMedia('avatar');

        if ($media) {
            foreach ($conversions as $conversion) {
                $urls[$conversion] = $media->getUrl($conversion);
            }
            // Add the original URL as a fallback
            $urls['original'] = $media->getUrl();
        } else {
            return null; // Return null if no media found for both the range and default avatar
        }

        return $urls;
    }

    /**
     * Register avatar collections for score ranges.
     */
    public function registerMediaCollections(): void
    {
        $ranges = ['1_2', '3_4', '5_6', '7_8', '9_10', '1_2_feminine', '3_4_feminine', '5_6_feminine', '7_8_feminine', '9_10_feminine'];
        foreach ($ranges as $range) {
            $this->addMediaCollection("avatar_{$range}");
        }

        $this->addMediaCollection('avatar'); // Default avatar collection
    }

    /**
     * Define media conversions for various avatar sizes.
     * Conversions are performed on each score range and the default avatar collection.
     *
     * @param Media|null $media
     */
    public function registerMediaConversions(Media $media = null): void
    {
        $sizes = ['24' => 24, '30px' => 30, '40px' => 40, '146px' => 146, '180px' => 180, '240px' => 240, '400px' => 400, '422px' => 422];

        foreach ($sizes as $label => $dimension) {
            $this->addMediaConversion($label)
                ->width($dimension)
                ->format('webp')
                ->quality(90)
                ->performOnCollections(
                    // default avatar
                    'avatar', 
                    
                    // masculine avatars
                    'avatar_1_2', 
                    'avatar_3_4', 
                    'avatar_5_6', 
                    'avatar_7_8', 
                    'avatar_9_10',

                    // feminine avatars
                    'avatar_1_2_feminine',
                    'avatar_3_4_feminine',
                    'avatar_5_6_feminine',
                    'avatar_7_8_feminine', 
                    'avatar_9_10_feminine'
                );
        }
    }

    /**
     * Generate an RGB color value from the hex color attribute.
     *
     * @return string|null
     */
    public function getColorRgbAttribute()
    {
        return $this->color ? $this->hexToRgb($this->color) : null;
    }

    /**
     * Convert hex color to RGB format.
     *
     * @param string $hex
     * @return string
     */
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

    /**
     * Get the default avatar URL.
     *
     * @return string|null
     */
    public function getAvatarAttribute()
    {
        $media = $this->getFirstMedia('avatar');
        return $media ? $media->getUrl() : null;
    }

    /**
     * Get the partner that owns the category.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * Check if this category is associated with a partner.
     *
     * @return bool
     */
    public function isPartnerCategory(): bool
    {
        return $this->apex_user_id !== null && $this->partner_id !== null;
    }
}
