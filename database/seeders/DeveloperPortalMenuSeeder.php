<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Outl1ne\MenuBuilder\Models\Menu;

class DeveloperPortalMenuSeeder extends Seeder
{
    /**
     * Create the developer portal menus if they don't exist.
     */
    public function run(): void
    {
        $menus = [
            ['name' => 'Developer Portal: Learn', 'slug' => 'portal-learn'],
            ['name' => 'Developer Portal: Network', 'slug' => 'portal-network'],
            ['name' => 'Developer Portal: Ecosystem', 'slug' => 'portal-ecosystem'],
            ['name' => 'Developer Portal: Build', 'slug' => 'portal-build'],
        ];

        foreach ($menus as $menu) {
            Menu::firstOrCreate(
                ['slug' => $menu['slug']],
                ['name' => $menu['name']]
            );
        }

        $this->command->info('Developer portal menus created.');
    }
}
