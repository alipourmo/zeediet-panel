<?php

namespace App\Services;

use App\Models\SystemSetting;

class AppointmentTimeDisplay
{
    private ?string $format = null;

    public function format(?string $time): string
    {
        if ($time === null || $time === '') {
            return '—';
        }

        $this->format ??= SystemSetting::where('key', 'appointment_time_format')->value('value') === 'H:i:s'
            ? 'H:i:s'
            : 'H:i';

        return substr($time, 0, $this->format === 'H:i:s' ? 8 : 5);
    }
}
