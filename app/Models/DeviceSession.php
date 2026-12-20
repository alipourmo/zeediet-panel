<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DeviceSession extends Model
{
    public const STATUSES = ['scheduled', 'completed', 'cancelled', 'missed'];

    protected $fillable = [
        'client_id', 'device_id', 'service_id', 'client_package_id', 'session_number', 'operator_id', 'appointment_id', 'session_date', 'status', 'status_note', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['session_date' => 'date', 'session_number' => 'integer'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function clientPackage(): BelongsTo
    {
        return $this->belongsTo(ClientPackage::class, 'client_package_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function packageCreditDecision(): HasOne
    {
        return $this->hasOne(PackageTransaction::class, 'reference_id')->where('reference_type', 'device_session');
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(DeviceSessionMeasurement::class, 'session_id')->orderBy('created_at');
    }
}
