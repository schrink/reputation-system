<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestLabel extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];

    public function quests()
    {
        return $this->belongsToMany(Quest::class, 'quest_quest_label', 'quest_label_id', 'quest_id');
    }
}
