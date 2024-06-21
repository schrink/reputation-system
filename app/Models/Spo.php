<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Spo extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'ticker',
        'homepage',
        'info',
    ];

    protected $casts = [
        'info' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
