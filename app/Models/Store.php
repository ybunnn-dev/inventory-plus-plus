<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'store_code',
    'name',
    'address',
    'phone',
    'email',
    'tin',
    'is_vat_registered',
    'is_active',
    'synced_at',
])]

class Store extends Model
{
    use HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_vat_registered' => 'boolean',
            'is_active' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function personnels(): HasMany
    {
        return $this->hasMany(Personnel::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function vatRates(): HasMany
    {
        return $this->hasMany(VatRate::class);
    }
}
