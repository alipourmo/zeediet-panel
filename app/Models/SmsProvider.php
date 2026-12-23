<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsProvider extends Model
{
    protected $fillable = ['name', 'identifier', 'driver', 'credentials', 'sender', 'base_url', 'enabled', 'credit', 'credit_checked_at'];
    protected $hidden = ['credentials'];
    protected function casts(): array
    {
        return ['credentials' => 'encrypted:array', 'enabled' => 'boolean', 'credit_checked_at' => 'datetime', 'credit' => 'decimal:4'];
    }
}
