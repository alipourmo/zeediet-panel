<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceSessionMeasurement extends Model
{
    protected $fillable = ['session_id', 'measurement_type', 'value', 'unit', 'text_value', 'recorded_by'];

    protected function casts(): array
    {
        return ['value' => 'decimal:2'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(DeviceSession::class, 'session_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
