<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpname extends Model
{
    protected $fillable = [
        'material_id',
        'stock_batch_id',
        'opname_date',
        'system_qty',
        'physical_qty',
        'difference',
        'reason',
        'waste_value',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'opname_date' => 'date',
        'system_qty' => 'float',
        'physical_qty' => 'float',
        'difference' => 'float',
        'waste_value' => 'float',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
