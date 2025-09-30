<?php
namespace App\Models;

use App\Services\LocalReputationScoreService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestActivityLog extends Model
{
    use HasFactory;

    protected static function boot()
    {
        parent::boot();

        // Invalidate cache when new activity log is created
        static::created(function ($log) {
            $scoreService = app(LocalReputationScoreService::class);
            $scoreService->invalidateUserCache($log->user_id);
        });

        // Also invalidate cache when activity log is updated (if points change)
        static::updated(function ($log) {
            if ($log->isDirty(['points', 'weighted_score', 'score'])) {
                $scoreService = app(LocalReputationScoreService::class);
                $scoreService->invalidateUserCache($log->user_id);
            }
        });
    }

    protected $fillable = [
        'user_id',
        'quest_id',
        'activity_id',
        'reputation_score_category_id',
        'weight',
        'points',
        'total_points',
        'score',
        'weighted_score',
        'sent_to_api_at',
        'source',
        'revoked_at',
        'revoked_reason',
        'revoked_by_admin'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'sent_to_api_at' => 'datetime',
        'revoked_at' => 'datetime',
        'revoked_by_admin' => 'boolean'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function quest()
    {
        return $this->belongsTo(Quest::class);
    }

    public function activity()
    {
        return $this->belongsTo(QuestActivity::class, 'activity_id');
    }

    public function category()
    {
        return $this->belongsTo(ReputationScoreCategory::class, 'reputation_score_category_id');
    }

    // Scope za ne-revoked logs
    public function scopeNotRevoked($query)
    {
        return $query->whereNull('revoked_at');
    }
}
