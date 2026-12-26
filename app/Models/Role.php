<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'store_id',
    'code',
    'name',
    'description',
    'is_active',
    'synced_at',
])]

class Role extends Model
{
    use HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function personnels(): BelongsToMany
    {
        return $this->belongsToMany(Personnel::class, 'personnel_roles', 'role_id', 'personnel_id')
            ->using(PersonnelRole::class)
            ->withPivot(['id', 'store_id', 'assigned_by', 'assigned_at', 'synced_at', 'deleted_at'])
            ->wherePivotNull('deleted_at')
            ->withTimestamps();
    }
}
