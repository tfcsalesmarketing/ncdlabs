<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotRule extends Model
{
    protected $fillable = [
        'name',
        'keywords',
        'match_type',
        'reply_type',
        'reply_text',
        'buttons_json',
        'media_url',
        'template_name',
        'priority',
        'is_active',
        'hit_count',
        'is_fallback',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_fallback' => 'boolean',
        'buttons_json' => 'array',
        'priority' => 'integer',
        'hit_count' => 'integer',
    ];
}
