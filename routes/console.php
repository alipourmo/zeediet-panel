<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('about:clinic', function () {
    $this->info('ZeeDiet Smart Clinic — modular monolith');
})->purpose('Display the ZeeDiet application identity.');
