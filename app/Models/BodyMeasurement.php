<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BodyMeasurement extends Model
{
    protected $fillable = [
        'assessment_id', 'metric_code', 'label_snapshot', 'measurement_group', 'body_region', 'frequency_khz',
        'value', 'text_value', 'unit', 'reference_min', 'reference_max', 'evaluation', 'display_order',
    ];

    protected function casts(): array
    {
        return ['value' => 'decimal:4', 'frequency_khz' => 'decimal:2', 'reference_min' => 'decimal:4', 'reference_max' => 'decimal:4'];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(BodyAssessment::class);
    }
}
