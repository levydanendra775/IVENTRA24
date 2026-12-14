<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'unit',
        'catalog_qty',
        'supplier_id',
        'supplier_catalog_name',
        'purchase_frequency',
        'reference_price',
        'lead_time_days',
        'shelf_life_days',
        'fefo_required',
        'storage_location',
        'stockout_per_month',
        'manual_min_stock',
        'order_status',
        'ordered_at',
        'ordered_by',
        'order_notes',
    ];

    protected $casts = [
        'catalog_qty' => 'float',
        'reference_price' => 'float',
        'lead_time_days' => 'integer',
        'shelf_life_days' => 'integer',
        'stockout_per_month' => 'integer',
        'manual_min_stock' => 'float',
        'ordered_at' => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function orderedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function activeBatchesFefo(): HasMany
    {
        return $this->hasMany(StockBatch::class)
            ->where('remaining_qty', '>', 0)
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('entry_date', 'asc')
            ->orderBy('id', 'asc');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(MaterialUsage::class);
    }

    public function opnames(): HasMany
    {
        return $this->hasMany(StockOpname::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(InventoryNotification::class);
    }
}
