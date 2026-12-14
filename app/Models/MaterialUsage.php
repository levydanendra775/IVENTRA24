<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialUsage extends Model
{
    protected $fillable = [
        'material_id',
        'usage_date',
        'quantity',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'usage_date' => 'date',
        'quantity' => 'float',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(UsageBatchAllocation::class);
    }
}
