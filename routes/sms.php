<?php

use App\Http\Controllers\Admin\SmsController;
use Illuminate\Support\Facades\Route;

Route::prefix('sms')->name('sms.')->middleware('permission:sms.view')->group(function () {
    Route::get('/', [SmsController::class, 'dashboard'])->name('dashboard');
    Route::get('/scheduled', [SmsController::class, 'messages'])->defaults('scheduled', true)->name('scheduled');
    Route::get('/history', [SmsController::class, 'messages'])->name('history');
    Route::post('/messages/{message}/cancel', [SmsController::class, 'cancel'])->middleware('permission:sms.send')->name('cancel');
    Route::post('/messages/{message}/reconcile', [SmsController::class, 'reconcile'])->middleware('permission:sms.manage')->name('reconcile');
    Route::get('/compose', [SmsController::class, 'compose'])->middleware('permission:sms.send')->name('compose');
    Route::post('/compose', [SmsController::class, 'send'])->middleware('permission:sms.send')->name('send');
    Route::middleware('permission:sms.manage')->group(function () {
        Route::get('/providers', [SmsController::class, 'providers'])->name('providers');
        Route::post('/providers', [SmsController::class, 'saveProvider'])->name('providers.store');
        Route::put('/providers/{provider}', [SmsController::class, 'saveProvider'])->name('providers.update');
        Route::post('/providers/{provider}/credit', [SmsController::class, 'credit'])->name('providers.credit');
        Route::get('/templates', [SmsController::class, 'templates'])->name('templates');
        Route::post('/templates', [SmsController::class, 'saveTemplate'])->name('templates.store');
        Route::put('/templates/{template}', [SmsController::class, 'saveTemplate'])->name('templates.update');
        Route::get('/rules', [SmsController::class, 'rules'])->name('rules');
        Route::post('/rules', [SmsController::class, 'saveRule'])->name('rules.store');
        Route::put('/rules/{rule}', [SmsController::class, 'saveRule'])->name('rules.update');
        Route::get('/settings', [SmsController::class, 'settings'])->name('settings');
        Route::put('/settings', [SmsController::class, 'saveSettings'])->name('settings.update');
        Route::post('/consent', [SmsController::class, 'consent'])->name('consent');
    });
});
