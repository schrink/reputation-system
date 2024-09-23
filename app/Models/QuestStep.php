<?php

namespace App\Models;

use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestStep extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = ['name', 'description', 'script_path', 'quest_id', 'media_embed', 'validation_type', 'script_params'];

    protected $casts = ['script_params' => 'array'];

    public function quest()
    {
        return $this->belongsTo(Quest::class);
    }

    public function userCompletions()
    {
        return $this->hasMany(QuestStepCompletion::class);
    }
}
