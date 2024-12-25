<?php

namespace App\Console\Commands;

use App\Models\QuestActivity;
use App\Models\QuestActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ResendScores extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:resend-scores';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'It will send the scores to the users who have not received the scores.';

    /**
     * Execute the console command.
     */
    public function handle()
    {

        $logs = QuestActivityLog::select('user_id', 'activity_id', 'score')
            ->get()
            ->groupBy(function ($log) {
                // Group by user_id + activity_id combined
                return $log->user_id . '-' . $log->activity_id;
            })
            // For each user_id+activity_id group, pick the row with the largest score
            ->map(function ($group) {
                return $group->sortByDesc('score')->first();
            });


        // Now each $logs element is just one QuestActivityLog (the largest score)
        foreach ($logs as $log) {
            // You can safely do $log->user_id, $log->score, etc.
            $walletAddress = User::find($log->user_id)->wallet_address;
            $activityIdentifier = QuestActivity::find($log->activity_id)->identifier;


            // Build API payload and mark sent_to_api_at
            $apiData = [
                'walletAddress' => $walletAddress,
                'activityId' => $activityIdentifier,
                'score' => $log->score,
            ];
            $log->update(['sent_to_api_at' => now()]);

            try {

                $response = Http::withHeaders([
                    'X-API-KEY' => env('MVPW_API_KEY'),
                    'Content-Type' => 'application/json',
                ])->post(config('services.mvp.base_url') . '/score', ['scores' => $apiData]);

                if ($response->successful()) {
                    Log::info('Successfully posted score to MVP API', ['data' => $apiData]);
                } else {
                    Log::error('Failed to post score to MVP API', ['response' => $response->body()]);
                    Log::info('Data', ['data' => $apiData]);
                }
            } catch (\Exception $e) {
                Log::error('Error posting score to MVP API', ['error' => $e->getMessage()]);
            }

            sleep(1); // Sleep for 1 second to avoid rate limiting
        }


    }
}
