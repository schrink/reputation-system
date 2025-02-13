<?php

namespace App\Models;

use App\Scopes\ShowOnProfile;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SocialAccount extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
    ];

    protected static function booted()
    {
        if (!app()->runningInConsole() && request()->is('nova-api/*')) {
            // Don't apply the global scope for Nova requests
            return;
        }
        static::addGlobalScope(new ShowOnProfile());
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
