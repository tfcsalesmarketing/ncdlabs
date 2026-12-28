<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsAppCampaign extends Model
{
    protected $table = 'whatsapp_campaigns';

    protected $fillable = [
        'name',
        'template_name',
        'language',
        'target_type',
        'target_tags',
        'parameters_json',
        'header_media_url',
        'total_recipients',
        'sent_count',
        'delivered_count',
        'read_count',
        'replied_count',
        'failed_count',
        'status',
        'scheduled_at',
        'completed_at',
        'created_by',
    ];

    protected $casts = [
        'parameters_json' => 'array',
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function recipients(): HasMany
    {
        return $this->hasMany(CampaignRecipient::class, 'campaign_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveryRate(): float
    {
        return $this->sent_count > 0 ? round(($this->delivered_count / $this->sent_count) * 100, 1) : 0.0;
    }

    public function readRate(): float
    {
        return $this->delivered_count > 0 ? round(($this->read_count / $this->delivered_count) * 100, 1) : 0.0;
    }
}
