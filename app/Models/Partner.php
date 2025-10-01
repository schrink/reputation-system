<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Partner extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'apex_user_id',
        'description',
        'website',
        'logo_image',
        'status',
    ];

    protected static function booted()
    {
        static::creating(function ($partner) {
            // Generate UUID only if not already set
            if (empty($partner->apex_user_id)) {
                $partner->apex_user_id = (string) Str::uuid();
            }
        });
    }

    protected $casts = [
        'apex_user_id' => 'string',
    ];

    /**
     * Get the reputation score categories associated with this partner.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function reputationScoreCategories(): HasMany
    {
        return $this->hasMany(ReputationScoreCategory::class);
    }
    
    
    /**
     * Get the quests associated with this partner.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function quests(): HasMany {
        return $this->hasMany(Quest::class);

    }
}
