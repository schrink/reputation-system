<?php

namespace Database\Factories;

use App\Models\ServiceType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->word,
            'service_type_id' => rand(1, 5), // Link to a service type
            'description' => $this->faker->paragraph,
            'contract_addresses' => [
                [
                    'key' => Str::random(16),
                    'layout' => 'contract_address',
                    'attributes' => [
                        'network' => $this->faker->randomElement(['nexus_join', 'nexus', 'vector', 'vector_testnet']),
                        'address' => $this->faker->regexify('0x[a-fA-F0-9]{40}'),
                    ],
                ],
            ],
            'service_repository_url' => $this->faker->url,
            'abi_json_url' => $this->faker->url,
            'api_reference' => [
                [
                    'key' => Str::random(16),  // Unique key for the API method
                    'layout' => 'api_method',  // Layout for the method
                    'attributes' => [
                        'method' => $this->faker->randomElement(['store', 'load', 'delete', 'update']),  // Random method name
                        'description' => $this->faker->randomElement([
                            'Storing data',
                            'Loading stored data',
                            'Deleting data',
                            'Updating data'
                        ]),  // Random method description
                        'returns' => $this->faker->randomElement(['None', 'struct', 'json']),  // Random return type
                        'events' => $this->faker->randomElement([
                            'DataStored (uid, dataHash, data)',
                            'DataLoaded (uid, dataHash)',
                            'DataDeleted (uid)',
                            'DataUpdated (uid, dataHash, newData)'
                        ]),  // Random event that is fired
                        'parameters' => [
                            [
                                'key' => Str::random(16),  // Unique key for the first parameter
                                'layout' => 'parameter',   // Layout for the parameter
                                'attributes' => [
                                    'name' => $this->faker->randomElement(['uid', 'dataHash', 'data', 'newData']),  // Random parameter name
                                    'type' => $this->faker->randomElement(['uint256', 'bytes32', 'string', 'bytes']),  // Random parameter type
                                ]
                            ],
                            [
                                'key' => Str::random(16),  // Unique key for the second parameter (optional)
                                'layout' => 'parameter',   // Layout for the second parameter
                                'attributes' => [
                                    'name' => $this->faker->randomElement(['uid', 'dataHash', 'status', 'token']),  // Another random parameter name
                                    'type' => $this->faker->randomElement(['string', 'uint256', 'bytes32', 'bool']),  // Another random parameter type
                                ]
                            ]
                        ],
                        'view' => $this->faker->boolean() ? 'True' : 'False'  // Randomly choose True or False for view
                    ]
                ]
            ],
        ];
    }
}
