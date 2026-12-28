<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutomationFlow extends Model
{
    protected $fillable = [
        'name',
        'trigger_keyword',
        'description',
        'steps_json',
        'is_active',
        'runs_count',
    ];

    protected $casts = [
        'steps_json' => 'array',
        'is_active' => 'boolean',
        'runs_count' => 'integer',
    ];
}
