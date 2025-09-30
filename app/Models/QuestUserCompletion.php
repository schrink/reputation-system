<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestUserCompletion extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 
        'quest_id', 
        'completed', 
        'completed_at', 
        'scores',
        'revoked_at',
        'revoked_reason', 
        'revoked_by_admin'
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'revoked_at' => 'datetime',
        'scores' => 'array',
        'completed' => 'boolean',
        'revoked_by_admin' => 'boolean'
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

    // Scope za ne-revoked quest completions
    public function scopeNotRevoked($query)
    {
        return $query->whereNull('revoked_at');
    }

    // Scope za revoked quest completions
    public function scopeRevoked($query)
    {
        return $query->whereNotNull('revoked_at');
    }

    // Helper method to check if quest is revoked
    public function isRevoked(): bool
    {
        return !is_null($this->revoked_at);
    }

    // Helper method to check if quest can be retried
    public function canRetry(): bool
    {
        return $this->isRevoked() && !$this->completed;
    }
}
