<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    public const TYPES = [
        'diet' => 'رژیم و تغذیه',
        'consultation' => 'مشاوره تغذیه',
        'assessment' => 'ارزیابی و آنالیز بدن',
        'plan_design' => 'طراحی و اصلاح برنامه غذایی',
        'device' => 'خدمت دستگاهی',
        'followup' => 'پایش و پشتیبانی',
    ];

    public const DELIVERY_MODES = [
        'in_person' => 'حضوری',
        'online' => 'آنلاین',
        'hybrid' => 'حضوری و آنلاین',
    ];

    protected $fillable = [
        'code', 'category_id', 'name', 'service_type', 'delivery_mode', 'description',
        'duration_minutes', 'requires_operator', 'requires_specialist', 'is_active',
    ];

    protected function casts(): array
    {
        return ['requires_operator' => 'boolean', 'requires_specialist' => 'boolean', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ServicePrice::class)->orderByDesc('effective_from');
    }

    public function appointments(): BelongsToMany
    {
        return $this->belongsToMany(Appointment::class, 'appointment_services')->withPivot('duration_minutes')->withTimestamps();
    }

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'device_services')->withTimestamps();
    }

    public function bodyRegions(): BelongsToMany
    {
        return $this->belongsToMany(BodyRegion::class, 'service_body_regions')->withTimestamps();
    }

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class, 'package_services')->withTimestamps();
    }

    public function currentPrice(): ?ServicePrice
    {
        return $this->prices()
            ->whereDate('effective_from', '<=', today())
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', today()))
            ->first();
    }
}
