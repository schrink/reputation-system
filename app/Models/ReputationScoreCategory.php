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

    public function questActivities()
    {
        return $this->hasMany(QuestActivity::class);
    }

    public function getAvatarAttribute()
    {
        $media = $this->getFirstMedia('avatar');
        return $media ? $media->getUrl() : null;
    }

    public function getAvatarUrlForScore($score)
    {
        $avatarRange = $this->getAvatarRange($score);
        $media = $this->getFirstMedia("avatar_{$avatarRange}");

        return $media ? $media->getUrl() : $this->getFirstMediaUrl('avatar'); // Fallback to main avatar if no specific range
    }

    private function getAvatarRange($score)
    {
        if ($score >= 1 && $score <= 2) return '1_2';
        if ($score >= 3 && $score <= 4) return '3_4';
        if ($score >= 5 && $score <= 6) return '5_6';
        if ($score >= 7 && $score <= 8) return '7_8';
        return '9_10'; // Default for highest score range
    }

    public function getColorRgbAttribute()
    {
        $rgbColor = $this->hexToRgb($this->color);
        return $rgbColor;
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

    public function registerMediaCollections(): void
    {
        $ranges = ['1_2', '3_4', '5_6', '7_8', '9_10'];
        foreach ($ranges as $range) {
            $this->addMediaCollection("avatar_{$range}");
        }

        $this->addMediaCollection('avatar'); // Default avatar collection
    }

    public function registerMediaConversions(Media $media = null): void
    {

         $this->addMediaConversion('30px')
            ->width(30)
            ->height(30)
            ->format('png')
            ->performOnCollections('avatar', 'avatar_1_2', 'avatar_3_4', 'avatar_5_6', 'avatar_7_8', 'avatar_9_10');


        $this->addMediaConversion('40px')
            ->width(40)
            ->height(40)
            ->format('png')
            ->performOnCollections('avatar', 'avatar_1_2', 'avatar_3_4', 'avatar_5_6', 'avatar_7_8', 'avatar_9_10');

        $this->addMediaConversion('422px')
            ->width(422)
            ->format('png')
            ->performOnCollections('avatar', 'avatar_1_2', 'avatar_3_4', 'avatar_5_6', 'avatar_7_8', 'avatar_9_10');

        $this->addMediaConversion('146px')
            ->width(146)
            ->format('png')
            ->performOnCollections('avatar', 'avatar_1_2', 'avatar_3_4', 'avatar_5_6', 'avatar_7_8', 'avatar_9_10');

        $this->addMediaConversion('400px')
            ->width(400)
            ->format('png')
            ->performOnCollections('avatar', 'avatar_1_2', 'avatar_3_4', 'avatar_5_6', 'avatar_7_8', 'avatar_9_10');

        $this->addMediaConversion('180px')
            ->width(180)
            ->format('png')
            ->performOnCollections('avatar', 'avatar_1_2', 'avatar_3_4', 'avatar_5_6', 'avatar_7_8', 'avatar_9_10');

          $this->addMediaConversion('240px')
            ->width(240)
            ->format('png')
            ->performOnCollections('avatar', 'avatar_1_2', 'avatar_3_4', 'avatar_5_6', 'avatar_7_8', 'avatar_9_10');
    }

    public function getAvatarUrlsAttribute()
    {
        $media = $this->getFirstMedia('avatar');
        if (!$media) {
            return null;
        }

        $conversions = ['40px', '422px', '146px', '400px', '240px', '30px', '180px'];
        $urls = [];

        foreach ($conversions as $conversion) {
            $urls[$conversion] = $media->getUrl($conversion);
        }

        // Add the original URL
        $urls['original'] = $media->getUrl();

        return $urls;
    }
}
