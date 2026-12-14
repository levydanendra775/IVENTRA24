<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierCatalogItem extends Model
{
    protected $fillable = [
        'code',
        'name',
        'supplier_source',
        'supplier_name',
        'unit',
        'reference_price',
        'category',
        'frequency',
        'catalog_qty',
        'price_updated_at',
        'notes',
    ];

    protected $casts = [
        'reference_price' => 'float',
        'catalog_qty' => 'float',
    ];
}
