<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestUserCompletion extends Model
{
    use HasFactory;

    protected $fillable = ['wallet_address', 'quest_id', 'completed'];

    public function quest()
    {
        return $this->belongsTo(Quest::class);
    }

    public function stepCompletions()
    {
        return $this->hasMany(QuestStepCompletion::class);
    }
}
