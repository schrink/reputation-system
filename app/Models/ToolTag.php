<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ToolTag extends Model
{
    use HasFactory;

    protected $fillable = ['title'];
    public $timestamps = false;


    public function tools()
    {
        return $this->belongsToMany(Tool::class);
    }
}
