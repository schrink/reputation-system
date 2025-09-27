<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class PointsByFilterEntry extends Model
{
    protected $table = 'points_by_filter_entries';

    protected $fillable = [
        'points',
        'last_logged_total_points', // IMPORTANT: This is cumulative points for a specific user + activity combination ✅
        'user_id',
        'category_id',  // 1=citizen, 2=mason, 3=sentinel, 4=senator, NULL=all categories
        'activity_id', // NULL if all activities, id if tied to an activity
        'date_period', // Fixed format, determined by filters in leaderboard page. So - 'alltime', '2025-09', '2025-10', '2025-11', '2025-12', etc.
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    public function category()
    {
        return $this->belongsTo(ReputationScoreCategory::class);
    }

    public function activity()
    {
        return $this->belongsTo(QuestActivity::class);
    }

    /**
     * Get/set the points attribute.
     * Divides by 100 when getting (database stores as integer cents)
     * Multiplies by 100 when setting (converts to integer cents for storage)
     */
    /* @todo remove this if we are not using it. Not sure why its necessary since points are stored regularly in db */
    /* protected function points(): Attribute
    {
        return Attribute::make(
            get: fn (int $value) => $value / 100,
            set: fn (int $value) => $value * 100,
        );
    } */
}
