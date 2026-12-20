<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUpReminder extends Model
{
    protected $fillable = ['task_id', 'remind_at', 'sent_at', 'status'];

    protected function casts(): array
    {
        return ['remind_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(FollowUpTask::class, 'task_id');
    }
}
