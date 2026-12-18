<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppTemplate extends Model
{
    protected $table = 'whatsapp_templates';

    protected $fillable = [
        'meta_template_id',
        'name',
        'language',
        'category',
        'status',
        'components_json',
    ];

    protected $casts = [
        'components_json' => 'array',
    ];
}
