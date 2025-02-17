<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\Tweet;
use App\Models\User;
use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;

class SubmitTweetForVerificationHandler implements ActionVerificationHandlerInterface
{
    /**
     * Checks if the user's login streak meets the required value.
     *
     * @param array $params Extracted parameters from the quest step.
     *                       Expected to contain 'streak_number'.
     * @param int $stepId The quest step identifier.
     * @param User $user The authenticated user.
     *
     * @return bool True if the user's login streak is greater than or equal to the required value;
     *              false otherwise.
     */
    public function verifyAction(array $params, int $stepId, $user): bool
    {
        $tweetId = $this->extractTweetId($params['tweet_url']);
        Tweet::firstOrCreate(['tweet_id' => $tweetId]);

        // Return status
        return "pending";
    }


    private function extractTweetId($url)
    {
        preg_match('/status\/(\d+)/', $url, $matches);
        return $matches[1] ?? null;
    }
}
