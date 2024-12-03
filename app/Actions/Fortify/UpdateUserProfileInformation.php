<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param array<string, mixed> $input
     */
    public function update(User $user, array $input): void
    {
        $isSpoRole = $input['spo'] === true;

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'photo' => ['nullable', 'mimes:jpg,jpeg,png', 'max:1024'],
            'builder' => ['boolean'],
            'spo' => ['boolean'],
            'developer' => ['boolean'],
            'community' => ['boolean'],
            'testnet_ticker' => $isSpoRole ? ['required', 'string', 'max:255'] : ['nullable', 'string', 'max:255'],
            'mainnet_address' => ['nullable', 'string', 'max:255'],
            'mainnet_ticker' => ['nullable', 'string', 'max:255'],
        ])->validateWithBag('updateProfileInformation');

        if (isset($input['photo'])) {
            $user->updateProfilePhoto($input['photo']);
        }

        if ($input['email'] !== $user->email &&
            $user instanceof MustVerifyEmail) {
            $this->updateVerifiedUser($user, $input);
        } else {
            $user->forceFill([
                'name' => $input['name'],
                'email' => $input['email'],
                'profile' => array_merge($user->profile ?? [], [
                    'builder' => $input['builder'],
                    'spo' => $input['spo'],
                    'developer' => $input['developer'],
                    'community' => $input['community'],
                    'testnet_ticker' => $isSpoRole ? $input['testnet_ticker'] : null,
                    'mainnet_address' => $input['mainnet_address'] ?? null,
                    'mainnet_ticker' => $input['mainnet_ticker'] ?? null,
                ]),
            ])->save();
        }
    }

    /**
     * Update the given verified user's profile information.
     *
     * @param array<string, string> $input
     */
    protected function updateVerifiedUser(User $user, array $input): void
    {
        $isSpoRole = $input['spo'];
        $user->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
            'email_verified_at' => null,
            'profile' => array_merge($user->profile ?? [], [
                'builder' => $input['builder'],
                'spo' => $input['spo'],
                'developer' => $input['developer'],
                'community' => $input['community'],
                'testnet_ticker' => $isSpoRole ? $input['testnet_ticker'] : null,
                'mainnet_address' => $input['mainnet_address'] ?? null,
                'mainnet_ticker' => $input['mainnet_ticker'] ?? null,
            ]),
        ])->save();

        $user->sendEmailVerificationNotification();
    }

    public function updateRepScoreProfile(User $user, array $input): void
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'country' => ['nullable', 'string', 'max:255'],
            'show_on_profile_name' => ['boolean'],
            'show_on_profile_email' => ['boolean'],
            'show_on_profile_country' => ['boolean'],
        ])->validateWithBag('updateProfileInformation');

        $user->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
            'profile' => array_merge($user->profile ?? [], [
                'country' => $input['country'] ?? null,
                'show_on_profile_name' => $input['show_on_profile_name'],
                'show_on_profile_email' => $input['show_on_profile_email'],
                'show_on_profile_country' => $input['show_on_profile_country'],
            ]),
        ])->save();

        if ($input['email'] !== $user->email &&
            $user instanceof MustVerifyEmail) {
            $this->updateVerifiedUser($user, $input);
        }
    }
}
