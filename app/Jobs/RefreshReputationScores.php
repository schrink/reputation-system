<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class RefreshReputationScores implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $users = User::notBanned()->whereNotNull('afns')->get();
        $batchSize = 100; // Adjust based on API rate limits
        $delayIncrement = 60; // 1-minute delay between batches

        $chunks = $users->chunk($batchSize);
        $delay = 0;

        // Log::info('Refreshing reputation scores for ' . $users->count() . ' users');
        foreach ($chunks as $chunk) {
            FetchUserScoresBatch::dispatch($chunk->pluck('id')->toArray())->delay($delay)->onQueue('scores');
            $delay += $delayIncrement;
        }
    }
}
