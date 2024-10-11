<?php

namespace App\Models;

use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quest extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = ['name', 'description', 'score', 'media_embed', 'expiry_date', 'badge'];

    protected $casts = [
        'expiry_date' => 'datetime',
        'badge' => 'array'
    ];

    public function reputationScoreCategory()
    {
        return $this->belongsTo(ReputationScoreCategory::class);
    }

    public function questActivities()
    {
        return $this->belongsToMany(QuestActivity::class, 'quest_activity_quest', 'quest_id', 'quest_activity_id')->withPivot('weight');;
    }

    public function steps()
    {
        return $this->hasMany(QuestStep::class);
    }

    public function questLabels()
    {

        return $this->belongsToMany(QuestLabel::class, 'quest_quest_label', 'quest_id', 'quest_label_id');
    }

    public function userCompletions()
    {
        return $this->hasMany(QuestUserCompletion::class);
    }
}
