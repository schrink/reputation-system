<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    protected $table = 'feedbacks';
    protected $fillable = ['type', 'message', 'user_info'];

    protected $casts = [
        'user_info' => 'array',
    ];
}
