<?php

namespace Database\Factories;

use App\Models\App;
use App\Models\AppCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AppFactory extends Factory
{
    protected $model = App::class;

    public function definition()
    {
        return [
            'title' => $this->faker->words(3, true),
            'description' => $this->faker->paragraph,
            'category_id' => $this->faker->randomElement(AppCategory::pluck('id')),
            'tags' => $this->faker->words(5, true),
            'ui_url' => $this->faker->url,
            'github_repo' => $this->faker->url,
            'apex_join' => $this->faker->boolean,
            'apex_nexus' => $this->faker->boolean,
            'text_tutorial' => $this->faker->paragraph,
            'child_friendly' => $this->faker->boolean,
            'gambling' => $this->faker->boolean,
            'explicit_language' => $this->faker->boolean,
            'explicit_visuals' => $this->faker->boolean,
            'version_number' => $this->faker->numerify('v#.#'),
            'contracts' => [
                [
                    'key' => Str::random(16), // Generate a unique key for each contract
                    'layout' => 'contract',   // The layout key is set to "contract"
                    'attributes' => [
                        'title' => $this->faker->word,  // Contract title
                        'address' => $this->faker->regexify('0x[a-fA-F0-9]{40}'), // Fake Ethereum address
                        'network' => $this->faker->randomElement(['nexus_join', 'nexus', 'vector', 'vector_testnet']), // Random network
                    ]
                ]
            ],
            'feature_list' => $this->faker->paragraph,
            'release_date' => $this->faker->date,
            'available_now' => $this->faker->boolean,
            'create_version_announcement' => $this->faker->boolean,
            'version_announcement_text' => $this->faker->paragraph,
        ];
    }
}
