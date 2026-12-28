<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookLog extends Model
{
    protected $fillable = [
        'event_type',
        'phone',
        'payload',
        'processed_ok',
        'error_message',
    ];

    protected $casts = [
        'payload' => 'array',
        'processed_ok' => 'boolean',
    ];
}
