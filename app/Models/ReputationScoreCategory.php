<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class ReputationScoreCategory extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

   protected $fillable = ['name', 'identifier', 'description', 'color'];

    public function quests()
    {
        return $this->hasMany(Quest::class);
    }

    public function questActivities()
    {
        return $this->hasMany(QuestActivity::class);
    }
}
