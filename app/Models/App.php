<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class App extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        'title',
        'description',
        'category_id',
        'tags',
        'ui_url',
        'github_repo',
        'apex_join',
        'apex_nexus',
        'text_tutorial',
        'child_friendly',
        'gambling',
        'explicit_language',
        'explicit_visuals',
        'version_number',
        'contracts',
        'feature_list',
        'release_date',
        'available_now',
        'create_version_announcement',
        'version_announcement_text',
    ];

    protected $casts = [
        'contracts' => 'array',
        'release_date' => 'date',
    ];

    public function category()
    {
        return $this->belongsTo(AppCategory::class, 'category_id');
    }
}
