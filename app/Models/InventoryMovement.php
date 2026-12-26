<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'store_id',
    'product_id',
    'batch_id',
    'type',
    'qty_change',
    'balance_after',
    'unit_cost',
    'total_cost',
    'avg_cost_after',
    'reference_type',
    'reference_id',
    'reference',
    'note',
    'recorded_by',
    'occurred_at',
    'synced_at',
])]
class InventoryMovement extends Model
{
    use HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'qty_change' => 'integer',
            'balance_after' => 'integer',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'avg_cost_after' => 'decimal:2',
            'occurred_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'batch_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'recorded_by');
    }
}
