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

        $allScores = [];

        foreach ($logs as $log) {
            $walletAddress = User::find($log->user_id)->wallet_address;
            $activityIdentifier = QuestActivity::find($log->activity_id)->identifier;

            $allScores[] = [
                'walletAddress' => $walletAddress,
                'activityId' => $activityIdentifier,
                'score' => (float)$log->score,
            ];

            // Mark that record as sent
            $log->update(['sent_to_api_at' => now()]);
        }

// Now send them all in one POST request
        try {
            $response = Http::withHeaders([
                'X-API-KEY' => env('MVPW_API_KEY'),
                'Content-Type' => 'application/json',
            ])->post(
                config('services.mvp.base_url') . '/score',
                ['scores' => $allScores]
            );

            if ($response->successful()) {
                // Log::info('Successfully posted scores to MVP API', ['data' => $allScores]);
            } else {
                Log::error('Failed to post scores to MVP API', ['response' => $response->body()]);
            }
        } catch (\Exception $e) {
            Log::error('Error posting scores to MVP API', ['error' => $e->getMessage()]);
        }


    }
}
