<?php

namespace App\Console\Commands;

use App\Faker\FantasyNameProvider;
use App\Models\RegistrationLink;
use Faker\Factory;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class Filler extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:filler';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {

        $faker = Factory::create();

        $faker->addProvider(new FantasyNameProvider($faker));

        $ref = $faker->randomElement(['telegram', 'discord']);

        User::create([
            'wallet_address' => '0x' . $faker->sha1,
            'name' => $faker->apexName(),
            'email' => null,
            'password' => bcrypt(Str::random(16)),
            'email_verified_at' => now(),
            'afns' => Str::lower(Str::padRight($faker->firstName() . $faker->lastName(), rand(8, 11), 'a')),
            'profile' => [
                'preferredRole' => $faker->numberBetween(1 ,3),
                'profile_address' => '0x' . $faker->sha1,
                'ref' => $ref,
            ]
        ]);

        $rl = RegistrationLink::where('token', $ref)->first();
        $rl->uses++;
        $rl->save();

    }
}
