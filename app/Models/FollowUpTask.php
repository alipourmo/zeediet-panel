<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FollowUpTask extends Model
{
    public const STATUSES = ['open', 'waiting', 'completed', 'cancelled'];
    public const PRIORITIES = ['low', 'normal', 'high'];

    protected $fillable = [
        'client_id', 'appointment_id', 'assigned_to', 'task_type', 'title', 'description', 'due_at', 'status', 'priority', 'created_by', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(FollowUpHistory::class, 'task_id')->orderByDesc('created_at');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(FollowUpReminder::class);
    }
}
