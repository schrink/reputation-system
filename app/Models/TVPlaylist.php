<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TVPlaylist extends Model
{
    use HasFactory;

    protected $table = 'tv_playlists';


    protected $fillable = ['name', 'description', 'is_personalized', 'pre_roll_item_id', 'post_roll_item_id'];

    public function items()
    {
        return $this->hasMany(TVPlaylistItem::class, 'playlist_id')->orderBy('order');
    }

    public function preRollItem()
    {
        return $this->belongsTo(TVItem::class, 'pre_roll_item_id');
    }

    public function postRollItem()
    {
        return $this->belongsTo(TVItem::class, 'post_roll_item_id');
    }
}
