<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TVPlaylistItem extends Model
{

    protected $table = 'tv_playlist_items';

    protected $fillable = ['playlist_id', 'tv_item_id', 'order'];

    public function tvItem()
    {
        return $this->belongsTo(TVItem::class, 'tv_item_id');
    }

    public function playlist()
    {
        return $this->belongsTo(TVPlaylist::class, 'playlist_id');
    }
}
