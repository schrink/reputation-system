<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tweet extends Model
{
      protected $fillable = [
        'tweet_id',
        'twitter_user_id',
        'author_id',
        'conversation_id',
        'content',
        'tweeted_at',
        'media',
        'status', // use status instead of is_valid
    ];

    protected $casts = [
        'media' => 'array',
    ];
    // Optionally, add status constants for clarity
    const STATUS_PENDING = 'pending';
    const STATUS_FINISHED = 'finished';
    const STATUS_INVALID = 'invalid';
}
