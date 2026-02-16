<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hold extends Model
{
    protected $fillable = [
        'slot_id',
        'idempotency_key',
        'status',
        'expires_at',
    ];
    
    protected $casts = [
        'slot_id' => 'integer',
        'idempotency_key' => 'string',
        'status' => 'string',
        'expires_at' => 'datetime',
    ];
    
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}
