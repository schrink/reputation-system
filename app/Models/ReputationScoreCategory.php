<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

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
}
