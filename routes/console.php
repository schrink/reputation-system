<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

//Artisan::command('inspire', function () {
//    $this->comment(Inspiring::quote());
//})->purpose('Display an inspiring quote')->hourly();

Schedule::command('backup:clean')->daily()->at('01:00');
Schedule::command('backup:run')->daily()->at('01:30');
Schedule::command('utxos:check-and-prepare')->everyFiveMinutes();
Schedule::command('app:check-faucet-requests')->everyFifteenMinutes();
// Schedule::command('queue:work --sleep=3 --tries=3')->withoutOverlapping()->everyMinute(); // TODO AF - doesn't seem to run locally
