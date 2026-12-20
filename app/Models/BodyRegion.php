<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BodyRegion extends Model
{
    protected $fillable = ['code', 'name', 'sort_order'];

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_body_regions')->withTimestamps();
    }
}
