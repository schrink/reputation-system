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
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'affiliated_entity' => ['nullable', 'string', 'max:255'],
            'discord_username' => ['nullable', 'string', 'max:255'],
            'social_media_handles' => ['nullable', 'string'],
            'builder' => ['boolean'],
            'spo' => ['boolean'],
            'developer' => ['boolean'],
            'community' => ['boolean'],
            'running_project' => ['nullable', 'string', 'max:255'],
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'affiliated_entity' => $input['affiliated_entity'],
            'discord_username' => $input['discord_username'],
            'social_media_handles' => $input['social_media_handles'],
            'builder' => $input['builder'],
            'spo' => $input['spo'],
            'developer' => $input['developer'],
            'community' => $input['community'],
            'running_project' => $input['running_project'],
        ]);

        Mail::to($user->email)->send(new WelcomeEmail($user));
        return $user;
    }
}
