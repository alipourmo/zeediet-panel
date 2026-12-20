<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentApproval extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['assessment_id', 'approver_id', 'action', 'comment'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(BodyAssessment::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
