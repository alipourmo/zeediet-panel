<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['client_package_id', 'transaction_type', 'sessions', 'reference_type', 'reference_id', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['sessions' => 'integer', 'created_at' => 'datetime'];
    }

    public function clientPackage(): BelongsTo
    {
        return $this->belongsTo(ClientPackage::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
