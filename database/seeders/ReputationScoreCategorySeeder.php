<?php

namespace Database\Seeders;

use App\Models\ReputationScoreCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ReputationScoreCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ReputationScoreCategory::create([
            'name' => 'Citizen',
            'identifier' => 'citizen',
        ]);

        ReputationScoreCategory::create([
            'name' => 'Sentinel',
            'identifier' => 'sentinel',
        ]);

        ReputationScoreCategory::create([
            'name' => 'Senator',
            'identifier' => 'senator',
        ]);

        ReputationScoreCategory::create([
            'name' => 'Mason',
            'identifier' => 'mason',
        ]);
    }
}
