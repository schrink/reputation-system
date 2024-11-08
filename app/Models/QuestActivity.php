<?php

namespace App\Models;

use App\Services\IdentityService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestActivity extends Model
{
    use HasFactory;

    protected static function boot()
    {
        parent::boot();

        static::created(function ($activity) {
            $service = app(IdentityService::class);
            $service->syncAddQuestActivity($activity);
        });

        static::updated(function ($activity) {
            $service = app(IdentityService::class);
            $service->syncUpdateQuestActivity($activity);
        });

        static::deleted(function ($activity) {
            $service = app(IdentityService::class);
            $service->syncDeleteQuestActivity($activity);
        });
    }

    protected $fillable = ['name', 'identifier', 'weight', 'reputation_score_category_id'];

    public function quests()
    {
        return $this->belongsToMany(Quest::class, 'quest_activity_quest', 'quest_activity_id', 'quest_id');
    }

    public function reputationScoreCategory()
    {
        return $this->belongsTo(ReputationScoreCategory::class);
    }

    public function logs()
    {
        return $this->hasMany(QuestActivityLog::class, 'activity_id');
    }
}
