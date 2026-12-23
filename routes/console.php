<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('sms:process')->everyMinute()->withoutOverlapping(10);
Schedule::command('sms:process --reports')->everyTenMinutes()->withoutOverlapping(10);

Artisan::command('about:clinic', function () {
    $this->info('ZeeDiet Smart Clinic — modular monolith');
})->purpose('Display the ZeeDiet application identity.');
