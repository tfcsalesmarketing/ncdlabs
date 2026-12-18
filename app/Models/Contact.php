<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'tags',
        'notes',
        'opted_in',
        'unread_count',
        'last_message_at',
    ];

    protected $casts = [
        'opted_in' => 'boolean',
        'unread_count' => 'integer',
        'last_message_at' => 'datetime',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class)->orderBy('id');
    }
}
