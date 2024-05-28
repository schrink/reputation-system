<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tool extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'link', 'category_id'];

    public function category()
    {
        return $this->belongsTo(ToolCategory::class);
    }

    public function tags()
    {
        return $this->belongsToMany(ToolTag::class);
    }
}
