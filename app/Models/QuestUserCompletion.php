<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestUserCompletion extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'quest_id', 'completed', 'completed_at', 'scores'];

    protected $casts = [
        'completed_at' => 'datetime',
        'scores' => 'array',
        'completed' => 'boolean',
    ];

    public function quest()
    {
        return $this->belongsTo(Quest::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function stepCompletions()
    {
        return $this->hasMany(QuestStepCompletion::class, 'quest_completion_id');
    }
}
