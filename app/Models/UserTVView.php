<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserTVView extends Model
{
    protected $table = 'user_tv_views';

    protected $fillable = ['tv_item_id', 'user_id', 'viewed_at'];

    public function item()
    {
        return $this->belongsTo(TVItem::class, 'tv_item_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
