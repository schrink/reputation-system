<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TVItem extends Model
{
    use HasFactory;

    protected $table = 'tv_items';

    protected $fillable = ['title', 'type', 'source', 'thumbnail', 'duration', 'metadata', 'pre_roll_item_id', 'post_roll_item_id'];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function preRollItem()
    {
        return $this->belongsTo(self::class, 'pre_roll_item_id');
    }

    public function postRollItem()
    {
        return $this->belongsTo(self::class, 'post_roll_item_id');
    }
}
