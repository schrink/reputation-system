<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasFactory;

    protected $table = 'quest_activity_quest';

    protected $guarded = [];

    public function quest()
    {
        return $this->belongsTo(Quest::class);
    }

    public function activity()
    {
        return $this->belongsTo(QuestActivity::class, 'quest_activity_id');
    }
}
