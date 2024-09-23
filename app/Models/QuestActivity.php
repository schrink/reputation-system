<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestActivity extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'identifier', 'weight', 'reputation_score_category_id'];

    public function quests()
    {
        return $this->belongsToMany(Quest::class, 'quest_activity_quest', 'quest_activity_id', 'quest_id');
    }

    public function reputationScoreCategory()
    {
        return $this->belongsTo(ReputationScoreCategory::class);
    }
}
