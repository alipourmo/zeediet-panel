<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Services\AppointmentTimeDisplay;

class Appointment extends Model
{
    use SoftDeletes;

    public const STATUSES = ['pending', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show'];

    protected $fillable = [
        'client_id', 'assigned_staff_id', 'assigned_operator_id', 'device_id', 'appointment_date', 'start_time', 'end_time', 'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['appointment_date' => 'date'];
    }

    public function formattedStartTime(): string
    {
        return app(AppointmentTimeDisplay::class)->format($this->start_time);
    }

    public function formattedEndTime(): string
    {
        return app(AppointmentTimeDisplay::class)->format($this->end_time);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }

    public function assignedOperator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_operator_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'appointment_services')->withPivot('duration_minutes')->withTimestamps();
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(AppointmentStatusHistory::class)->orderBy('created_at');
    }
}
