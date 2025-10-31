<?php

use App\Console\Commands\QuestStepRetry;
use App\Jobs\RefreshReputationScores;
use Carbon\Carbon;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();



Schedule::command('backup:clean')->daily()->at('01:00');
Schedule::command('backup:run')->daily()->at('01:30');
Schedule::command('utxos:check-and-prepare')->everyFiveMinutes();
Schedule::command('app:check-faucet-requests')->everyFifteenMinutes();
Schedule::job(new RefreshReputationScores, 'scores')->hourly();
Schedule::command('reputation:quests-process-manual')->hourly();
Schedule::command('tweets:fetch')->cron('*/16 * * * *');
Schedule::command('tweets:process-autopending')->hourly();

// Schedule the MVP API retry command
Schedule::command('app:retry-mvp-sync')->twiceDaily(1, 13);
// Or use ->cron('0 */12 * * *'); for every 12 hours starting at midnight

// Schedule login streak updates - runs daily at 00:30 to reset streaks for users inactive 7+ days
Schedule::command('users:update-login-streaks --days=7')->daily()->at('00:30');

Schedule::command('reputation:calculate-scores')->everyMinute();

// Generate reward snapshot once on November 1, 2025 at 00:00 UTC for cAP3X distribution
Schedule::command('rewards:generate-snapshot')
    ->dailyAt('00:00')
    ->when(function () {
        return Carbon::now('UTC')->format('Y-m-d') === '2025-11-01';
    });
