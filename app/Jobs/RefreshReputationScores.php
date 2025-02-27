<?php
namespace App\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RefreshReputationScores implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle()
    {
        $users = User::whereNotNull('afns')->get();
        $batchSize = 100; // Adjust based on API rate limits
        $delayIncrement = 60; // 1-minute delay between batches

        $chunks = $users->chunk($batchSize);
        $delay = 0;

        Log::info('Refreshing reputation scores for ' . $users->count() . ' users');
        foreach ($chunks as $chunk) {
            FetchUserScoresBatch::dispatch($chunk->pluck('id')->toArray())->delay($delay);
            $delay += $delayIncrement;
        }
    }
}
