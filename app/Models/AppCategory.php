<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function apps()
    {
        return $this->hasMany(App::class, 'category_id');
    }
}
