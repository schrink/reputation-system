<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Outl1ne\MenuBuilder\Models\Menu;
use Outl1ne\MenuBuilder\Models\MenuItem;
use Laravel\Scout\Searchable;

class Documentation extends Model
{
    use HasFactory;
    use Searchable;

    protected $guarded = [];

    protected $casts = [
        'last_edited_at' => 'datetime',
        'legacy_menu' => 'boolean',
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
            // Sync legacy docs menu when legacy_menu changes
            if ($documentation->isDirty('legacy_menu')) {
                $menu = Menu::where('slug', 'docs')->first();
                if (!$menu) {
                    return;
                }
                $menuItem = MenuItem::where('menu_id', $menu->id)
                    ->where('data->documentation_id', $documentation->id)
                    ->first();
                if ($documentation->legacy_menu && !$menuItem) {
                    MenuItem::create([
                        'menu_id' => $menu->id,
                        'name' => $documentation->title,
                        'value' => '/documentation/' . $documentation->slug,
                        'order' => MenuItem::where('menu_id', $menu->id)->max('order') + 1,
                        'locale' => 'en_US',
                        'class' => 'Outl1ne\MenuBuilder\MenuItemTypes\MenuItemStaticURLType',
                        'target' => '_self',
                        'data' => ['documentation_id' => $documentation->id],
                    ]);
                }
                if (!$documentation->legacy_menu && $menuItem) {
                    $menuItem->delete();
                }
            }
        });

        static::created(function ($documentation) {
            // Only add to legacy docs menu when legacy_menu is true (old frontend).
            // New-portal-only docs (legacy_menu = false) are served only via developer portal API.
            if ($documentation->legacy_menu ?? true) {
                $menu = Menu::where('slug', 'docs')->first();
                if ($menu) {
                    MenuItem::create([
                        'menu_id' => $menu->id,
                        'name' => $documentation->title,
                        'value' => '/documentation/' . $documentation->slug,
                        'order' => MenuItem::where('menu_id', $menu->id)->max('order') + 1,
                        'locale' => 'en_US',
                        'class' => 'Outl1ne\MenuBuilder\MenuItemTypes\MenuItemStaticURLType',
                        'target' => '_self',
                        'data' => ['documentation_id' => $documentation->id]
                    ]);
                }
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

    // Define which fields are searchable by algolia
    public function toSearchableArray()
    {
        return [
            'title'   => $this->limitBytes($this->title, 9000), // Limit title to 100 bytes
            'content' => $this->limitBytes($this->content, 9000), // Limit content to 500 bytes
            'slug' => $this->slug,
        ];
    }

    // Define condition for record to be searchable (indexed on algolia)
    public function shouldBeSearchable()
    {
        return $this->role !== 'admin';  // If only visible to admin don't index for search
    }

    /**
     * Truncate the string to fit within the given byte size.
     *
     * @param  string  $value
     * @param  int     $maxBytes
     * @return string
     */
    protected function limitBytes($value, $maxBytes)
    {
        // Convert the string to UTF-8 encoding to count bytes correctly
        $value = mb_convert_encoding($value, 'UTF-8');

        // If the string length in bytes is within the limit, return it as is
        if (mb_strlen($value, '8bit') <= $maxBytes) {
            return $value;
        }

        // Start with an empty string
        $truncatedValue = '';
        $byteCount = 0;

        // Loop through the string one character at a time
        for ($i = 0; $i < mb_strlen($value); $i++) {
            // Get one character at a time
            $char = mb_substr($value, $i, 1);

            // Calculate the byte length of the character
            $charBytes = mb_strlen($char, '8bit');

            // If adding this character would exceed the byte limit, stop the loop
            if ($byteCount + $charBytes > $maxBytes) {
                break;
            }

            // Add the character to the result and increase the byte count
            $truncatedValue .= $char;
            $byteCount += $charBytes;
        }

        return $truncatedValue;
    }
}
