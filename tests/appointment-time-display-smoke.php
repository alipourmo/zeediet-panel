<?php

// Run with PHP 8.3. Uses an isolated in-memory database.
use App\Models\SystemSetting;
use App\Services\AppointmentTimeDisplay;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
Schema::create('system_settings', function ($table) {
    $table->id();
    $table->string('key');
    $table->text('value')->nullable();
    $table->timestamps();
});

function verifyTime(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

verifyTime((new AppointmentTimeDisplay)->format('16:00:00') === '16:00', 'Default must omit seconds');
SystemSetting::insert(['key' => 'appointment_time_format', 'value' => 'H:i:s']);
verifyTime((new AppointmentTimeDisplay)->format('17:00:12') === '17:00:12', 'Seconds setting must be respected');
verifyTime((new AppointmentTimeDisplay)->format(null) === '—', 'Missing time must be handled');
foreach (['H:i', 'H:i:s'] as $format) {
    verifyTime(Validator::make(['format' => $format], ['format' => 'required|string|in:H:i,H:i:s'])->passes(), 'Valid format rejected');
}
echo "Appointment time display smoke test passed.\n";
