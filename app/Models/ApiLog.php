<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiLog extends Model
{
    protected $fillable = [
        'method',
        'endpoint',
        'status_code',
        'latency_ms',
        'memory_mb',
        'memory_percent',
        'is_error',
        'ip_address',
        'user_id',
        'error_message',
    ];

    protected $casts = [
        'is_error'       => 'boolean',
        'latency_ms'     => 'float',
        'memory_mb'      => 'float',
        'memory_percent' => 'float',
    ];
}