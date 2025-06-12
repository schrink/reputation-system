<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use App\Models\Tweet;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FetchTweetsCommand extends Command
{
    protected $signature = 'tweets:fetch {tweet_id? : Fetch a specific tweet by tweet_id} {--reset-validity : Reset all tweets to be valid}';
    protected $description = 'Fetch tweets, including media, from the Twitter API';

    public function handle()
    {
        // Check if we need to reset validity for all tweets
        if ($this->option('reset-validity')) {
            $this->info('Resetting validity for all tweets...');
            Tweet::query()->update(['is_valid' => true]);
            $this->info('All tweets have been marked as valid.');
        }

        // Check for specific tweet_id argument
        $tweetIdArg = $this->argument('tweet_id');
        if ($tweetIdArg) {
            $pendingTweets = Tweet::where('tweet_id', $tweetIdArg)->get();
            if ($pendingTweets->isEmpty()) {
                $this->error("No tweet found with tweet_id: $tweetIdArg");
                return 1;
            }
        } else {
            // 1. Get tweets needing an update (e.g. missing content)
            $pendingTweets = Tweet::whereNull('content')
                ->where(function($query) {
                    $query->where('is_valid', '!=', 0)
                          ->orWhereNull('is_valid');
                })
                ->limit(100)
                ->get();
        }

        if ($pendingTweets->isEmpty()) {
            Log::info('No tweets to fetch.');
            $this->info('No tweets to fetch.');
            return 0;
        }


        // 2. Build the list of IDs
        $tweetIds = $pendingTweets->pluck('tweet_id')->implode(',');

        Log::info('Fetching tweets with IDs: ' . $tweetIds);

        // 3. Make the Twitter API call with expansions
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.twitter.bearer_token'),
        ])->get('https://api.twitter.com/2/tweets', [
            'ids' => $tweetIds,
            'tweet.fields' => 'created_at,text,author_id,conversation_id,attachments',
            'expansions' => 'attachments.media_keys,referenced_tweets.id',
            'media.fields' => 'type,url,duration_ms,preview_image_url,alt_text',
        ]);

        Log::info('Twitter API response: ' . $response->body());
        if ($response->failed()) {
            $this->error('Failed to fetch tweets: ' . $response->body());
            return 1;
        }

        $json = $response->json();
        $fetchedTweets = $json['data'] ?? [];
        $includes = $json['includes'] ?? [];

        // Get the list of tweet IDs that were returned from the API
        $returnedIds = collect($fetchedTweets)->pluck('id')->toArray();

        // Mark tweets as invalid if they weren't returned in the API response
        foreach ($pendingTweets as $tweet) {
            if (!in_array($tweet->tweet_id, $returnedIds)) {
                Log::warning("Tweet ID {$tweet->tweet_id} not found in Twitter API response - marking as invalid");
                $tweet->is_valid = false;
                $tweet->save();
            }
        }

        // Prepare a quick lookup: media_key => media object
        $mediaMap = [];
        if (!empty($includes['media'])) {
            foreach ($includes['media'] as $mediaItem) {
                $mediaMap[$mediaItem['media_key']] = $mediaItem;
            }
        }

        // 4. Loop over the returned tweets and store data
        foreach ($fetchedTweets as $tw) {
            $tweetModel = Tweet::where('tweet_id', $tw['id'])->first();
            if (!$tweetModel) {
                continue;
            }


            $tweetedAt = isset($tw['created_at'])
                ? Carbon::parse($tw['created_at'])->toDateTimeString()
                : null;

            // Main tweet fields
            $tweetModel->content = $tw['text'] ?? '';
            $tweetModel->tweeted_at      = $tweetedAt ?? null;
            $tweetModel->author_id = $tw['author_id'] ?? null;
            $tweetModel->conversation_id = $tw['conversation_id'] ?? null;
            // Mark tweet as valid since it was returned by the API
            $tweetModel->is_valid = true;

            // Handle media if present
            $mediaData = [];
            if (isset($tw['attachments']['media_keys'])) {
                foreach ($tw['attachments']['media_keys'] as $mKey) {
                    if (isset($mediaMap[$mKey])) {
                        $mediaData[] = $mediaMap[$mKey];
                    }
                }
            }

            $tweetModel->media = $mediaData; // store entire array as JSON
            $tweetModel->save();
        }

        $this->info('Tweets fetched and updated (including media).');
        return 0;
    }
}
