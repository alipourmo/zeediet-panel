<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsMessage extends Model
{
    protected $guarded = [];
    protected $hidden = ['recipient', 'body'];
    protected function casts(): array
    {
        return ['recipient' => 'encrypted', 'body' => 'encrypted', 'scheduled_at' => 'datetime',
            'claimed_at' => 'datetime', 'sent_at' => 'datetime', 'delivered_at' => 'datetime',
            'checked_at' => 'datetime', 'estimated_cost' => 'decimal:4'];
    }
    public function provider(): BelongsTo { return $this->belongsTo(SmsProvider::class, 'provider_id'); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function maskedRecipient(): string
    {
        $number = (string) $this->recipient;
        return strlen($number) > 4 ? '••••'.substr($number, -4) : '••••';
    }
}
