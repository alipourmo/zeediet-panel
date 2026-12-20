<?php

namespace App\Services;

use App\Models\SystemSetting;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class AppointmentSchedule
{
    public const DAYS = [
        'saturday' => ['label' => 'شنبه', 'carbon_day' => 6],
        'sunday' => ['label' => 'یکشنبه', 'carbon_day' => 0],
        'monday' => ['label' => 'دوشنبه', 'carbon_day' => 1],
        'tuesday' => ['label' => 'سه‌شنبه', 'carbon_day' => 2],
        'wednesday' => ['label' => 'چهارشنبه', 'carbon_day' => 3],
        'thursday' => ['label' => 'پنجشنبه', 'carbon_day' => 4],
        'friday' => ['label' => 'جمعه', 'carbon_day' => 5],
    ];

    public const RESOURCES = [
        'device' => 'دستگاه',
        'nutritionist' => 'متخصص تغذیه',
    ];

    public function defaults(): array
    {
        $hours = [];
        foreach (self::DAYS as $day => $meta) {
            $isFriday = $day === 'friday';
            $hours[$day] = [
                'device' => [
                    'enabled' => ! $isFriday,
                    'start' => $isFriday ? null : '08:00',
                    'end' => $isFriday ? null : '20:00',
                ],
                'nutritionist' => [
                    'enabled' => ! $isFriday,
                    'start' => $isFriday ? null : '16:00',
                    'end' => $isFriday ? null : '20:00',
                ],
            ];
        }

        return $hours;
    }

    public function current(): array
    {
        $value = SystemSetting::where('key', 'appointment_hours')->value('value');
        $stored = is_string($value) ? json_decode($value, true) : null;
        $hours = $this->defaults();

        if (! is_array($stored)) {
            return $hours;
        }

        foreach (self::DAYS as $day => $meta) {
            foreach (self::RESOURCES as $resource => $label) {
                $slot = $stored[$day][$resource] ?? null;
                if (! is_array($slot)) {
                    continue;
                }
                $hours[$day][$resource] = [
                    'enabled' => filter_var($slot['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'start' => $slot['start'] ?? null,
                    'end' => $slot['end'] ?? null,
                ];
            }
        }

        return $hours;
    }

    /**
     * @param list<string> $resources
     */
    public function assertWithinHours(array $resources, string $date, string $start, string $end): void
    {
        $carbonDate = CarbonImmutable::parse($date, config('app.timezone'));
        $dayKey = collect(self::DAYS)
            ->search(fn (array $day): bool => $day['carbon_day'] === $carbonDate->dayOfWeek);
        $hours = $this->current();

        foreach (array_unique($resources) as $resource) {
            $window = $hours[$dayKey][$resource] ?? null;
            if (! is_array($window) || ! ($window['enabled'] ?? false)
                || ! is_string($window['start'] ?? null) || ! is_string($window['end'] ?? null)
                || $start < $window['start'] || $end > $window['end']) {
                $label = self::RESOURCES[$resource] ?? 'منبع';
                throw ValidationException::withMessages([
                    'start_time' => 'این بازه خارج از ساعات کاری '.$label.' در تنظیمات کلینیک است.',
                ]);
            }
        }
    }

    public function dayKeyForDate(string $date): string
    {
        $dayOfWeek = CarbonImmutable::parse($date, config('app.timezone'))->dayOfWeek;
        foreach (self::DAYS as $key => $meta) {
            if ($meta['carbon_day'] === $dayOfWeek) {
                return $key;
            }
        }

        return 'friday';
    }
}
