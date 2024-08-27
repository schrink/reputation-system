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
     * @param  array<string, mixed>  $input
     */
    public function update(User $user, array $input): void
    {
        $isSpoRole = $input['spo'] === true;

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'photo' => ['nullable', 'mimes:jpg,jpeg,png', 'max:1024'],
            'builder' => ['required', 'boolean'],
            'spo' => ['required', 'boolean'],
            'developer' => ['required', 'boolean'],
            'community' => ['required', 'boolean'],
            'testnet_ticker' => $isSpoRole ? ['required', 'string','min:3','max:255','unique:users'] // if SPO, validate...
                : ['nullable','string','max:255'], // ...otherwise just basic validation (just in case) (NULL will be added to db regardless)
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
                'builder' => $input['builder'],
                'spo' => $input['spo'],
                'developer' => $input['developer'],
                'community' => $input['community'],
                'testnet_ticker' => $isSpoRole ? $input['testnet_ticker'] : NULL, // if user deselected the SPO role, their testnet ticker will be removed too
            ])->save();
        }
    }

    /**
     * Update the given verified user's profile information.
     *
     * @param  array<string, string>  $input
     */
    protected function updateVerifiedUser(User $user, array $input): void
    {
        $isSpoRole = $input['spo'];
        $user->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
            'email_verified_at' => null,
            'builder' => $input['builder'],
            'spo' => $input['spo'],
            'developer' => $input['developer'],
            'community' => $input['community'],
            'testnet_ticker'=> $isSpoRole ? $input['testnet_ticker'] : NULL
        ])->save();

        $user->sendEmailVerificationNotification();
    }
}
