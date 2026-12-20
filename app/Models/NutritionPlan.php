<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class NutritionPlan extends Model
{
    public const STATUSES = ['draft', 'published', 'archived'];

    protected $fillable = ['client_id', 'nutritionist_id', 'title', 'status', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function nutritionist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nutritionist_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(NutritionPlanVersion::class, 'plan_id')->orderByDesc('version_number');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(NutritionPlanVersion::class, 'plan_id')->ofMany('version_number', 'max');
    }
}
