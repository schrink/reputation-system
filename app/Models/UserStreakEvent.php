<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserStreakEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'event_type',
        'previous_streak',
        'new_streak',
        'previous_last_login_date',
        'new_last_login_date',
        'reason',
        'app_timezone',
        'client_timezone_offset_minutes',
        'client_local_date',
        'source',
    ];

    protected $casts = [
        'previous_last_login_date' => 'date',
        'new_last_login_date' => 'date',
        'client_local_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}


