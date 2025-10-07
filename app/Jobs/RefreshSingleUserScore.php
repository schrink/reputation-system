<?php
namespace App\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RefreshSingleUserScore implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userId;

    public function __construct($userId)
    {
        $this->userId = $userId;
    }

    public function handle()
    {
        $user = User::find($this->userId);
        if ($user) {
            // Log::info('Refreshing with job reputation score for user ' . $user->id);
            $scores = User::fetchScoresForSingleUser($user->wallet_address);
            if ($scores) {
                $allScores = Cache::get('reputation_scores_all_users', ['scores' => [], 'last_updated' => Carbon::now()]);
                $allScores['scores'][$user->id] = $scores;
                $allScores['last_updated'] = Carbon::now();
                Cache::put('reputation_scores_all_users', $allScores, 60 * 60);
            }
        }
    }
}
