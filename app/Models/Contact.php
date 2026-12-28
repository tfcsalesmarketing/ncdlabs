<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'assigned_to',
        'conversation_status',
        'source',
        'custom_attributes',
        'unread_count',
        'last_message_at',
        'last_inbound_at',
        'last_message_preview',
    ];

    protected $casts = [
        'opted_in' => 'boolean',
        'unread_count' => 'integer',
        'custom_attributes' => 'array',
        'last_message_at' => 'datetime',
        'last_inbound_at' => 'datetime',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class)->orderBy('id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function activityNotes(): HasMany
    {
        return $this->hasMany(ContactNote::class)->latest();
    }

    public function tagList(): array
    {
        if (! $this->tags) {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $this->tags))));
    }

    public function isWindowOpen(): bool
    {
        return $this->last_inbound_at && $this->last_inbound_at->gt(now()->subHours(24));
    }

    public function windowRemainingLabel(): string
    {
        if (! $this->isWindowOpen()) {
            return 'Expired';
        }
        $mins = (int) now()->diffInMinutes($this->last_inbound_at->copy()->addHours(24), false);
        $hrs = intdiv(max(0, $mins), 60);
        $rem = max(0, $mins) % 60;
        return "{$hrs}h {$rem}m left";
    }
}
