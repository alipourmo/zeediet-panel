<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientConsent extends Model
{
    protected $fillable = ['client_id', 'consent_type', 'is_granted', 'granted_at'];

    protected function casts(): array
    {
        return ['is_granted' => 'boolean', 'granted_at' => 'datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
