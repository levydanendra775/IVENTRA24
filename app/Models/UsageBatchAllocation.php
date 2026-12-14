<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsageBatchAllocation extends Model
{
    protected $fillable = [
        'material_usage_id',
        'stock_batch_id',
        'quantity_taken',
    ];

    protected $casts = [
        'quantity_taken' => 'float',
    ];

    public function usage(): BelongsTo
    {
        return $this->belongsTo(MaterialUsage::class, 'material_usage_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }
}
