<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class BadgeElement extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'type', 'file_path'];

    protected $appends = ['url'];

    /**
     * Accessor to get the URL of the badge element file.
     */
    public function getUrlAttribute()
    {
        $disk = $this->type === 'background' ? 'badge_elements_backgrounds' : 'badge_elements_figures';
        return Storage::disk($disk)->url($this->file_path);
    }
}
