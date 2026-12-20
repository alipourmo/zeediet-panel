<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BodyAssessment extends Model
{
    public const STATUSES = ['draft', 'pending_review', 'approved', 'rejected'];

    protected $fillable = [
        'client_id', 'device_id', 'operator_id', 'nutritionist_id', 'assessment_date', 'height_cm', 'body_score',
        'target_weight_kg', 'weight_control_kg', 'fat_control_kg', 'muscle_control_kg', 'report_file_path',
        'notes', 'status', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'datetime',
            'height_cm' => 'decimal:2',
            'body_score' => 'decimal:2',
            'target_weight_kg' => 'decimal:2',
            'weight_control_kg' => 'decimal:2',
            'fat_control_kg' => 'decimal:2',
            'muscle_control_kg' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function nutritionist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nutritionist_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(BodyMeasurement::class)->orderBy('display_order');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(AssessmentApproval::class)->orderBy('created_at');
    }
}
