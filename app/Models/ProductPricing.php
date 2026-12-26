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
    'tax_type_id',
    'selling_price',
    'is_latest',
    'effective_from',
    'effective_to',
    'set_by',
    'reason',
    'synced_at',
])]
class ProductPricing extends Model
{
    use HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'is_latest' => 'boolean',
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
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

    public function taxType(): BelongsTo
    {
        return $this->belongsTo(TaxType::class);
    }

    public function setter(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'set_by');
    }
}
