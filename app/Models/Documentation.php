<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Outl1ne\MenuBuilder\Models\Menu;
use Outl1ne\MenuBuilder\Models\MenuItem;

class Documentation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'last_edited_at' => 'datetime',
    ];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($documentation) {
            $documentation->last_edited_by = auth()->id() ?? 1; // default to user ID 1 if not authenticated
            $documentation->last_edited_at = now();
        });

        static::updating(function ($documentation) {
            $documentation->last_edited_by = auth()->id();
            $documentation->last_edited_at = now();
        });

        static::created(function ($documentation) {
            $menu = Menu::where('slug', 'docs')->first();
            if ($menu) {
                MenuItem::create([
                    'menu_id' => $menu->id,
                    'name' => $documentation->title,
                    'value' => '/documentation/' . $documentation->slug, // adjust this to match your route structure
                    'order' => MenuItem::where('menu_id', $menu->id)->max('order') + 1,
                    'locale' => 'en_US',
                    'class' => 'Outl1ne\MenuBuilder\MenuItemTypes\MenuItemStaticURLType',
                    'target' => '_self',
                    'data' => ['documentation_id' => $documentation->id]
                ]);
            }
        });

        static::deleting(function ($documentation) {
            $menu = Menu::where('slug', 'docs')->first();
            if ($menu) {
                $menuItem = MenuItem::where('menu_id', $menu->id)
                    ->where('data->documentation_id', $documentation->id)
                    ->first();
                if ($menuItem) {
                    $menuItem->delete();
                }
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'last_edited_by');
    }

    public function version()
    {
        return $this->belongsTo(Version::class);
    }
}
