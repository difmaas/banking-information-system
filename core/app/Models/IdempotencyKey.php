<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdempotencyKey extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'service',
        'key',
        'method',
        'path',
        'status_code',
        'response',
        'expires_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'response' => 'array',
        'expires_at' => 'datetime',
    ];
}
