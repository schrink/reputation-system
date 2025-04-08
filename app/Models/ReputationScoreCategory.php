<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ReputationScoreCategory extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    public $appends = ['avatar', 'color_rgb'];

    protected $fillable = ['name', 'identifier', 'description', 'color', 'metadata'];

    protected $casts = [
        'metadata' => 'json',
    ];

    protected static function booted()
    {
        static::saved(function () {
            Cache::forget('rep_score_categories');
        });

        static::deleted(function () {
            Cache::forget('rep_score_categories');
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
        $ranges = ['1_2', '3_4', '5_6', '7_8', '9_10'];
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
                ->performOnCollections('avatar', 'avatar_1_2', 'avatar_3_4', 'avatar_5_6', 'avatar_7_8', 'avatar_9_10');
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
}
