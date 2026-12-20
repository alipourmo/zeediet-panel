<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientPackage extends Model
{
    public const STATUSES = ['active', 'expired', 'completed', 'cancelled'];

    protected $fillable = ['client_id', 'package_id', 'invoice_id', 'purchased_sessions', 'paid_amount', 'purchase_date', 'start_date', 'expiry_date', 'status', 'created_by'];

    protected function casts(): array
    {
        return [
            'purchased_sessions' => 'integer',
            'paid_amount' => 'decimal:2',
            'purchase_date' => 'date',
            'start_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PackageTransaction::class, 'client_package_id');
    }

    public function deviceSessions(): HasMany
    {
        return $this->hasMany(DeviceSession::class, 'client_package_id');
    }

    public function remainingSessions(): int
    {
        return (int) $this->transactions()->sum('sessions');
    }
}
