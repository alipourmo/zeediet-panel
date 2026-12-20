<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $fillable = ['name', 'description', 'total_sessions', 'price', 'validity_days', 'is_active'];

    protected function casts(): array
    {
        return ['total_sessions' => 'integer', 'price' => 'decimal:2', 'validity_days' => 'integer', 'is_active' => 'boolean'];
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'package_services')->withTimestamps();
    }

    public function clientPackages(): HasMany
    {
        return $this->hasMany(ClientPackage::class);
    }
}
