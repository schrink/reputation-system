<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestStepCompletion extends Model
{
    use HasFactory;

    protected $fillable = ['quest_step_id', 'user_id', 'proofs', 'locked_at', 'status', 'proofs->comment'];

    protected $casts = [
        'proofs' => 'array',
        'locked_at' => 'datetime'
    ];

    public function questStep()
    {
        return $this->belongsTo(QuestStep::class);
    }


    public function getQuestTitleAttribute()
    {
        return $this->questStep ? $this->questStep->quest->name ?? 'N/A' : 'N/A';
    }

//    public function questUserCompletion()
//    {
//        return $this->belongsTo(QuestUserCompletion::class);
//    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
