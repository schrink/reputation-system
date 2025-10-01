<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpaceMessage extends Model
{
    protected $fillable = [
        'sender_id',
        'receiver_id',
        'original_content',
        'translated_content',
        'type',
        'reply_to_id'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(SpaceMessage::class, 'reply_to_id');
    }

    public function replies()
    {
        return $this->hasMany(SpaceMessage::class, 'reply_to_id');
    }
} 