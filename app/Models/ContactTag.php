<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactTag extends Model
{
    protected $fillable = [
        'name',
        'color',
        'description',
    ];
}
