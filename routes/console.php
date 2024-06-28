<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

//Artisan::command('inspire', function () {
//    $this->comment(Inspiring::quote());
//})->purpose('Display an inspiring quote')->hourly();


Schedule::command('utxos:check-and-prepare')->hourly();
Schedule::command('queue:listen --sleep=3 --tries=3')->withoutOverlapping()->hourly();
