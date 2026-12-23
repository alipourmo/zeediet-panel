<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsRule extends Model
{
    protected $fillable = ['name', 'event', 'template_id', 'minutes_before', 'enabled'];
    protected function casts(): array { return ['enabled' => 'boolean']; }
    public function template(): BelongsTo { return $this->belongsTo(SmsTemplate::class, 'template_id'); }
}
