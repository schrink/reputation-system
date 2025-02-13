<?php

namespace App\RepScore\Verification\Verifiers;

use App\Models\SocialAccount;
use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\VerificationResult;
use App\Services\QuestStateMachine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SocialLoginVerifier implements Verifier
{
    /**
     * Verifies the social login step.
     *
     * Expected input keys:
     * - 'user' (array): The social user data.
     * - 'show_on_profile_name' (boolean): Whether to show the name on the profile.
     * - 'network' (string): The social network identifier.
     *
     * This verifier updates or creates a SocialAccount record for the current user,
     * marks the step as "completed" using the QuestStateMachine, and returns a detailed
     * VerificationResult.
     *
     * @param int   $stepId The quest step identifier.
     * @param array $inputs The input data.
     *
     * @return VerificationResult
     *
     * @throws ValidationException If required input is missing.
     */
    public function verify(int $stepId, array $inputs): VerificationResult
    {
        // Validate required input structure.
        $validator = Validator::make($inputs, [
            'user'                 => 'required|array',
            'show_on_profile_name' => 'required|boolean',
            'network'              => 'required|string',
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $user     = Auth::user();
        $userId   = $user->id;
        $socialUser = $inputs['user'];
        $network  = $inputs['network'];

        // Update or create the SocialAccount.
        $socialAccount = SocialAccount::updateOrCreate(
            [
                'user_id'     => $userId,
                'provider'    => $network,
                'provider_id' => $socialUser['id'] ?? null,
            ],
            [
                'show_on_profile' => $inputs['show_on_profile_name'] ? 'yes' : 'no',
                'access_token'      => $socialUser['auth_date'] ?? null,
                'refresh_token'     => null,
            ]
        );

        // Use the QuestStateMachine to mark the step as completed.
        $questStateMachine = app(QuestStateMachine::class);
        // Here we include the social account info (converted to array) as part of the proof.
        $questStateMachine->moveToState(
            $stepId,
            $userId,
            'completed',
            ['social_account' => $socialAccount->toArray()]
        );

        // Return the result so that the front end can see what was submitted.
        return new VerificationResult(
            success: true,
            status: 'completed',
            proof: ['social_account' => $socialAccount->toArray()],
            message: 'Social login verified and step completed.'
        );
    }
}
