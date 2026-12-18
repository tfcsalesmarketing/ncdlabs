<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppCampaign extends Model
{
    protected $table = 'whatsapp_campaigns';

    protected $fillable = [
        'name',
        'template_name',
        'language',
        'total_recipients',
        'sent_count',
        'failed_count',
        'status',
    ];
}
