<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestStepCompletion extends Model
{
    use HasFactory;

    protected $fillable = ['quest_step_id', 'quest_user_completion_id', 'completed', 'proofs'];

    protected $casts = [
        'proofs' => 'array',
    ];

    public function questStep()
    {
        return $this->belongsTo(QuestStep::class);
    }

    public function questUserCompletion()
    {
        return $this->belongsTo(QuestUserCompletion::class);
    }
}
