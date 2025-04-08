<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class GenerateSanctumToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * Example: php artisan sanctum:generate-token --user=1 --abilities=manage-quests,other-ability --name=my-ai-token
     *
     * @var string
     */
    protected $signature = 'sanctum:generate-token
                            {--user= : The ID of the user to generate the token for}
                            {--abilities= : Comma-separated list of abilities for the token}
                            {--name= : The name for the token (optional)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a Sanctum API token for a user with specific abilities';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $userId = $this->option('user');
        $abilitiesInput = $this->option('abilities');
        $tokenName = $this->option('name') ?? 'generated-token-' . Str::random(10); // Default name if not provided

        if (!$userId) {
            $this->error('User ID is required. Use --user=<id>');
            return 1; // Indicate error
        }

        $user = User::find($userId);

        if (!$user) {
            $this->error("User with ID {$userId} not found.");
            return 1;
        }

        if (empty($abilitiesInput)) {
             $this->warn('No abilities specified. Generating token with no specific abilities.');
             $abilities = [];
        } else {
             // Split the comma-separated string into an array
            $abilities = explode(',', $abilitiesInput);
            // Trim whitespace from each ability
            $abilities = array_map('trim', $abilities);
        }


        // Create the token
        $token = $user->createToken($tokenName, $abilities);

        $this->info("Token generated successfully for user: {$user->email}");
        $this->info("Token Name: {$tokenName}");
        $this->info("Abilities: " . ($abilities ? implode(', ', $abilities) : 'None'));
        $this->warn("Plain Text Token (store this securely!):");
        $this->line($token->plainTextToken); // Output the plain-text token

        return 0; // Indicate success
    }
}
