<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReputationScoreCategory extends Model
{
    use HasFactory;

   protected $fillable = ['name', 'identifier'];

    public function quests()
    {
        return $this->hasMany(Quest::class);
    }

    public function questActivities()
    {
        return $this->hasMany(QuestActivity::class);
    }
}
