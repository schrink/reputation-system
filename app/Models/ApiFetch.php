<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiFetch extends Model
{
    protected $guarded = [];

    protected $casts = [
        'data' => 'array',
    ];
}
