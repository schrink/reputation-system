<?php

namespace App\Models;

use App\Scopes\PublishedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Browsershot\Browsershot;
use Spatie\Image\Image;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quest extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        'name', 
        'partner_id', 
        'description', 
        'score', 
        'media_embed', 
        'expiry_date', 
        'badge', 
        'badge_type',
        'quest_type_id',
        'badge_name',
        'badge_description',
        'badge_benefits',
        'is_team_quest',
        'legacy_quest'
    ];

    protected $casts = [
        'expiry_date' => 'datetime',
        'badge' => 'array',
        'badge_benefits' => 'array',
        'is_team_quest' => 'boolean',
        'legacy_quest' => 'boolean'
    ];

    protected $appends = ['display_name'];

    protected static function booted()
    {
        static::saving(function ($model) {
            if (!$model->badge && $model->getOriginal('badge')) {
                $model->badge = $model->getOriginal('badge');
            }
        });

        static::saved(function ($model) {
            $model->generateBadge();

        });

        if (!app()->runningInConsole() && (request()->is('nova-api/*') || request()->is('*/preview'))) {
            // Don't apply the global scope for Nova requests
            return;
        }
        static::addGlobalScope(new PublishedScope);
    }

    public function getDisplayNameAttribute()
    {
        return $this->name . ' - ' . Str::limit($this->description, 150);
    }

    public function reputationScoreCategory()
    {
        return $this->belongsTo(ReputationScoreCategory::class);
    }

    public function questActivities()
    {
        return $this->belongsToMany(QuestActivity::class, 'quest_activity_quest', 'quest_id', 'quest_activity_id')->withPivot('weight');
    }

    public function steps()
    {
        return $this->hasMany(QuestStep::class);
    }

    public function questLabels()
    {

        return $this->belongsToMany(QuestLabel::class, 'quest_quest_label', 'quest_id', 'quest_label_id');
    }

    public function userCompletions()
    {
        return $this->hasMany(QuestUserCompletion::class);
    }

    public function questType()
    {
        return $this->belongsTo(QuestType::class);
    }
    
    /**
     * Get the partner that owns the quest.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function generateBadge()
    {
        $badgeData = $this->badge;

        if ($badgeData) {
            $backgroundElement = BadgeElement::find($badgeData['background_id']);
            $figureElement = BadgeElement::find($badgeData['figure_id']);

            $backgroundUrl = $backgroundElement
                ? Storage::disk('badge_elements_backgrounds')->url($backgroundElement->file_path)
                : '';
            $figureUrl = $figureElement
                ? Storage::disk('badge_elements_figures')->url($figureElement->file_path)
                : '';

            $badgeData = array_merge($badgeData, [
                'background_url' => $backgroundUrl,
                'figure_url' => $figureUrl,
            ]);

            // Encode the JSON and then Base64 encode it
            $badgeDataJson = json_encode($badgeData, JSON_UNESCAPED_SLASHES);
            $badgeDataEncoded = base64_encode($badgeDataJson);

            $filename = uniqid() . '.png';
            $outputPath = storage_path('app/public/badges/' . $filename);

            // Use the Base64 encoded data in the URL
            $url = 'https://' . env('REP_DOMAIN') . '/badge/render?badgeData=' . $badgeDataEncoded;

            Log::info("Rendering badge from URL: {$url}");
            Log::info("Attempting to save badge to: {$outputPath}");

            try {
                Browsershot::url($url)
                    ->windowSize(200, 200)
                    ->waitUntilNetworkIdle()
                    ->setOption('omitBackground', true)
                    ->save($outputPath);

                if (file_exists($outputPath)) {
                    Log::info("Badge successfully created at: {$outputPath}");
                    
                    // Add media to collection and let Media Library handle the file management
                    // Media Library will copy/move the file to its destination and handle cleanup
                    $this->addMedia($outputPath)
                        ->toMediaCollection('badge');
                        
                    Log::info("Badge added to Media Library collection, file will be managed by Media Library");
                } else {
                    Log::error("Badge image could not be created at: {$outputPath}");
                }
            } catch (\Exception $e) {
                Log::error("Badge generation failed: " . $e->getMessage());
            }
        }
    }


    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('badge')
            ->singleFile(); // Ensures only one badge image is kept at a time
            
        $this->addMediaCollection('cover')
            ->singleFile(); // Ensures only one cover image is kept at a time
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('large')
            ->width(200)
            ->height(200)
            ->keepOriginalImageFormat()
            ->performOnCollections('badge');

        $this->addMediaConversion('medium')
            ->width(100)
            ->height(100)
            ->keepOriginalImageFormat()
            ->performOnCollections('badge');

        $this->addMediaConversion('small')
            ->width(50)
            ->height(50)
            ->keepOriginalImageFormat()
            ->performOnCollections('badge');

        // Cover image conversions
        $this->addMediaConversion('cover_large')
            ->width(1536)
            ->height(1024)
            ->keepOriginalImageFormat()
            ->performOnCollections('cover');

        $this->addMediaConversion('cover_medium')
            ->width(768)
            ->height(512)
            ->keepOriginalImageFormat()
            ->performOnCollections('cover');

        $this->addMediaConversion('cover_thumbnail')
            ->width(384)
            ->height(256)
            ->keepOriginalImageFormat()
            ->performOnCollections('cover');
    }

    public function parent()
    {
        return $this->belongsTo(Quest::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Quest::class, 'parent_id')->orderBy('order')->with('children');
    }

    public function activityLogs()
    {
        return $this->hasMany(QuestActivityLog::class);
    }

    public function dependencies()
    {
        return $this->belongsToMany(Quest::class, 'quest_dependencies', 'quest_id', 'dependency_quest_id');
    }

    public function dependentQuests()
    {
        return $this->belongsToMany(Quest::class, 'quest_dependencies', 'dependency_quest_id', 'quest_id');
    }


    public function canBeUnlockedBy(User $user)
    {
        foreach ($this->dependencies as $dependency) {
            if (!$user->hasCompletedQuest($dependency->id)) {
                return false;
            }
        }
        return true;
    }
}
