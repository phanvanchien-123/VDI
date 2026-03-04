<?php

use App\Jobs\SyncAllZohoDataJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:oauth2-refresh-offline')->everyMinute();

Schedule::job(new SyncAllZohoDataJob)->dailyAt('12:00'); //first sync of the day
Schedule::job(new SyncAllZohoDataJob)->dailyAt('23:00'); //last sync of the day