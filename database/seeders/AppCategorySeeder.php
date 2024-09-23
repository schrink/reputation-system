<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AppCategory;

class AppCategorySeeder extends Seeder
{
    public function run()
    {
        $categories = ['Game', 'DeFi', 'Utility', 'Social', 'Education'];

        foreach ($categories as $category) {
            AppCategory::create(['name' => $category]);
        }
    }
}
