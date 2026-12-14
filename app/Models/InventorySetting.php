<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventorySetting extends Model
{
    protected $fillable = [
        'key',
        'label',
        'value',
        'description',
    ];

    protected $casts = [
        'value' => 'float',
    ];
}
