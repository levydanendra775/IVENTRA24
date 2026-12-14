<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryNotification extends Model
{
    protected $fillable = [
        'material_id',
        'stock_batch_id',
        'alert_type',
        'severity',
        'target_roles',
        'title',
        'message',
        'is_resolved',
        'resolved_at',
    ];

    protected $casts = [
        'target_roles' => 'array',
        'is_resolved' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }
}
