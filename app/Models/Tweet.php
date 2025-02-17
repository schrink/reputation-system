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
        'media',       // Because we're storing media as JSON
        'is_valid',
    ];

    protected $casts = [
        'media' => 'array',
    ];
}
