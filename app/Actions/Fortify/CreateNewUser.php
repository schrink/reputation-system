<?php

namespace App\Actions\Fortify;

use App\Mail\WelcomeEmail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param array<string, string> $input
     */
    public function create(array $input): User
    {
        $isSpoRole = $input['spo'] === true;

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'profile' => ['nullable', 'array'],
            'profile.affiliated_entity' => ['nullable', 'string', 'max:255'],
            'profile.discord_username' => ['nullable', 'string', 'max:255'],
            'profile.social_media_handles' => ['nullable', 'string'],
            'profile.builder' => ['boolean'],
            'profile.spo' => ['boolean'],
            'profile.developer' => ['boolean'],
            'profile.community' => ['boolean'],
            'profile.running_project' => ['nullable', 'string', 'max:255'],
            'profile.testnet_ticker' => $isSpoRole ? ['required', 'string', 'min:3', 'max:255', 'unique:users']
                : ['nullable', 'string', 'max:255'],
            'profile.mainnet_address' => ['nullable', 'string',  'max:255'],
             'profile.mainnet_ticker' => ['nullable', 'string',  'max:255'],
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'profile' => [
                'affiliated_entity' => $input['affiliated_entity'] ?? null,
                'discord_username' => $input['discord_username'] ?? null,
                'social_media_handles' => $input['social_media_handles'] ?? null,
                'builder' => $input['builder'] ?? false,
                'spo' => $input['spo'] ?? false,
                'developer' => $input['developer'] ?? false,
                'community' => $input['community'] ?? false,
                'running_project' => $input['running_project'] ?? null,
                'testnet_ticker' => $isSpoRole ? $input['testnet_ticker'] : null,
                'mainnet_address' => $isSpoRole ? $input['mainnet_address'] : null,
                'mainnet_ticker' => $isSpoRole ? $input['mainnet_ticker'] : null,
            ],
        ]);

        Mail::to($user->email)->send(new WelcomeEmail($user));
        return $user;
    }
}
