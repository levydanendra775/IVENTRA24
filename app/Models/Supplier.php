<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = [
        'excel_no',
        'name',
        'catalog_alias',
        'phone',
        'supplied_items',
        'branches',
        'address',
        'notes',
        'needs_confirmation',
    ];

    protected $casts = [
        'needs_confirmation' => 'boolean',
    ];

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }
}
