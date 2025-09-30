<?php

namespace App\Console\Commands;

use App\Models\QuestActivityLog;
use App\Models\User;
use App\Services\MvpApiService;
use Illuminate\Console\Command;

class SyncSocialUserScores extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reputation:quests-sync-social-scores {userId}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync locally stored quest scores to MVP API when social user connects wallet';

    /**
     * Execute the console command.
     */
    public function handle(MvpApiService $mvpApiService): void
    {
        $userId = $this->argument('userId');
        $user = User::findOrFail($userId);
        
        if (!$user->wallet_address) {
            $this->error('User must have wallet_address to sync scores');
            return;
        }
        
        $localLogs = QuestActivityLog::where('user_id', $userId)
            ->whereNotNull('locally_stored_at')
            ->whereNull('sent_to_api_at')
            ->get();
            
        $this->info("Found {$localLogs->count()} locally stored scores to sync");
        
        foreach ($localLogs as $log) {
            $activity = $log->activity;
            
            if ($activity && $activity->identifier) {
                $success = $mvpApiService->sendScore(
                    walletAddress: $user->wallet_address,
                    activityIdentifier: $activity->identifier,
                    score: (float)$log->score,
                    logId: $log->id
                );
                
                if ($success) {
                    $mvpApiService->markLogAsSent($log);
                    $this->info("Synced score for activity {$activity->identifier}");
                } else {
                    $this->error("Failed to sync score for activity {$activity->identifier}");
                }
            }
        }
        
        $user->getReputationScores(true); // Refresh cache
        $this->info('Score synchronization completed');
    }
}
