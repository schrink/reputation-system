<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TVRecommendation extends Model
{
    protected $table = 'tv_recommendations';

    protected $fillable = ['tv_item_id', 'user_id', 'score'];

    public function item()
    {
        return $this->belongsTo(TVItem::class, 'tv_item_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
