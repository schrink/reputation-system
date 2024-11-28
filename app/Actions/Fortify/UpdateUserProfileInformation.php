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
            'profile.builder' => ['required', 'boolean'],
            'profile.spo' => ['required', 'boolean'],
            'profile.developer' => ['required', 'boolean'],
            'profile.community' => ['required', 'boolean'],
            'profile.testnet_ticker' => $isSpoRole ? ['required', 'string', 'min:3', 'max:255', Rule::unique('users', 'profile->testnet_ticker')->ignore($user->id)]
                : ['nullable', 'string', 'max:255'],
            'profile.mainnet_address' => ['nullable', 'string', 'max:255'],
            'profile.mainnet_ticker' => ['nullable', 'string', 'max:255'],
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
                    'builder' => $input['profile']['builder'],
                    'spo' => $input['profile']['spo'],
                    'developer' => $input['profile']['developer'],
                    'community' => $input['profile']['community'],
                    'testnet_ticker' => $isSpoRole ? $input['profile']['testnet_ticker'] : null,
                    'mainnet_address' => $input['profile']['mainnet_address'] ?? null,
                    'mainnet_ticker' => $input['profile']['mainnet_ticker'] ?? null,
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
                'builder' => $input['profile']['builder'],
                'spo' => $input['profile']['spo'],
                'developer' => $input['profile']['developer'],
                'community' => $input['profile']['community'],
                'testnet_ticker' => $isSpoRole ? $input['profile']['testnet_ticker'] : null,
                'mainnet_address' => $input['profile']['mainnet_address'] ?? null,
                'mainnet_ticker' => $input['profile']['mainnet_ticker'] ?? null,
            ]),
        ])->save();

        $user->sendEmailVerificationNotification();
    }
}
