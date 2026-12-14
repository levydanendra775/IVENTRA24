<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockBatch extends Model
{
    protected $fillable = [
        'material_id',
        'supplier_id',
        'batch_number',
        'entry_date',
        'expiry_date',
        'initial_qty',
        'remaining_qty',
        'unit_price',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'expiry_date' => 'date',
        'initial_qty' => 'float',
        'remaining_qty' => 'float',
        'unit_price' => 'float',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(UsageBatchAllocation::class);
    }
}
