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

class FetchUserScoresBatch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userIds;

    public function __construct($userIds)
    {
        $this->userIds = $userIds;
    }

    public function handle()
    {
        $users = User::whereIn('id', $this->userIds)->get();
        $allScores = Cache::get('reputation_scores_all_users', ['scores' => [], 'last_updated' => Carbon::now()]);

        foreach ($users as $user) {
            $scores = User::fetchScoresForSingleUser($user->wallet_address);
            if ($scores) {
                $allScores['scores'][$user->id] = $scores;
            }
        }

        $allScores['last_updated'] = Carbon::now();
        Cache::put('reputation_scores_all_users', $allScores, 60 * 60);
    }
}
