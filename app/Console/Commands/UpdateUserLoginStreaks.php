<?php

namespace App\Console\Commands;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\UserStreakEvent;

class UpdateUserLoginStreaks extends Command
{
    protected $signature = 'users:update-login-streaks {--dry-run : Show what would be updated without making changes} {--days=7 : Number of days of inactivity before resetting streak}';
    protected $description = 'Reset login streaks for users who have been inactive for extended periods';

    public function handle()
    {
        $inactiveDays = (int) $this->option('days');
        $cutoffDate = Carbon::today()->subDays($inactiveDays)->toDateString();
        $isDryRun = $this->option('dry-run');
        
        if ($isDryRun) {
            $this->info("DRY RUN MODE - No changes will be made");
        }
        
        $this->info("Looking for users inactive for {$inactiveDays}+ days (last login before {$cutoffDate})");
        
        // Find users who were last active before the cutoff date (missed many days)
        $usersToReset = User::where('last_login_date', '<', $cutoffDate)
            ->whereNotNull('last_login_date')
            ->whereNotNull('wallet_address') // Only users with wallet
            ->where('login_streak', '>', 0) // Only users with active streaks
            ->get();
            
        $resetCount = 0;
        
        $this->info("Found {$usersToReset->count()} users with long-term expired streaks:");
        
        foreach ($usersToReset as $user) {
            $lastLogin = Carbon::parse($user->last_login_date);
            $daysMissed = $lastLogin->diffInDays(Carbon::today());
            
            $this->line("  - User {$user->id} ({$user->name}): Last login {$user->last_login_date}, streak was {$user->login_streak}, missed {$daysMissed} days");
            
            if (!$isDryRun) {
                $previousStreak = (int)$user->login_streak;
                $user->login_streak = 0;
                $user->save();

                // Log the cron reset
                UserStreakEvent::create([
                    'user_id' => $user->id,
                    'event_type' => 'cron_reset',
                    'previous_streak' => $previousStreak,
                    'new_streak' => 0,
                    'previous_last_login_date' => $user->last_login_date,
                    'new_last_login_date' => $user->last_login_date,
                    'reason' => "inactive for {$inactiveDays}+ days",
                    'app_timezone' => config('app.timezone'),
                    'source' => 'command',
                ]);
            }
            
            $resetCount++;
        }
        
        if ($resetCount > 0) {
            $message = $isDryRun 
                ? "Would reset login streaks for {$resetCount} users (inactive {$inactiveDays}+ days)" 
                : "Reset login streaks for {$resetCount} users (inactive {$inactiveDays}+ days)";
            
            Log::info($message);
            $this->info($message);
        } else {
            $this->info("No users found with long-term expired streaks");
        }
        
        return 0;
    }
} 