<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUpHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['task_id', 'action', 'channel', 'outcome', 'summary', 'follow_up_at', 'user_id'];

    protected function casts(): array
    {
        return ['follow_up_at' => 'datetime', 'created_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(FollowUpTask::class, 'task_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
