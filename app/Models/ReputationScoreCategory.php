<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
        $this
            ->addMediaCollection('avatar');
//        ->useFallbackUrl('/images/anonymous-user.jpg')
//        ->useFallbackPath(public_path('/images/anonymous-user.jpg'));
    }

    public function registerMediaConversions(Media $media = null): void
{
    $this->addMediaConversion('40px')
        ->width(40)
        ->height(40)
        ->format('png')
        ->performOnCollections('avatar');

    $this->addMediaConversion('422px')
        ->width(422)
        ->format('png')
        ->performOnCollections('avatar');

    $this->addMediaConversion('146px')
        ->width(146)
        ->format('png')
        ->performOnCollections('avatar');

    $this->addMediaConversion('400px')
        ->width(400)
        ->format('png')
        ->performOnCollections('avatar');

    $this->addMediaConversion('240px')
        ->width(240)
        ->format('png')
        ->performOnCollections('avatar');
}

    public function getAvatarUrlsAttribute()
    {
        $media = $this->getFirstMedia('avatar');
        if (!$media) {
            return null;
        }

        $conversions = ['40px', '422px', '146px', '400px', '240px'];
        $urls = [];

        foreach ($conversions as $conversion) {
            $urls[$conversion] = $media->getUrl($conversion);
        }

        // Add the original URL
        $urls['original'] = $media->getUrl();

        return $urls;
    }
}
