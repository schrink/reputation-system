<?php

namespace App\RepScore\Verification\Handlers;

use App\Models\Tweet;
use App\Models\User;
use App\RepScore\Verification\Contracts\FormVerificationHandlerInterface;

class SubmitTweetForVerificationHandler implements FormVerificationHandlerInterface
{
    public function verifyFormData(array $inputs, int $stepId, string $scriptPath): mixed
    {
        $tweetId = $this->extractTweetId($inputs['tweet_url']);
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
