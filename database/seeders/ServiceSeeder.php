<?php

namespace Database\Seeders;

use App\Models\ServiceType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
//        ServiceType::create(['name' => 'Smart Contract']);
//        ServiceType::create(['name' => 'API']);
//        ServiceType::create(['name' => 'Webhook']);
//        ServiceType::create(['name' => 'Websocket']);
//        ServiceType::create(['name' => 'GraphQL']);
        \App\Models\Service::factory()->count(10)->create();
    }
}
