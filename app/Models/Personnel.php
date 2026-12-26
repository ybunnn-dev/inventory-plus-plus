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
    'user_id',
    'employee_code',
    'first_name',
    'middle_name',
    'last_name',
    'phone',
    'address',
    'hired_at',
    'is_active',
    'synced_at',
])]

class Personnel extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'personnels';

    protected function casts(): array
    {
        return [
            'hired_at' => 'date',
            'is_active' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'personnel_roles', 'personnel_id', 'role_id')
            ->using(PersonnelRole::class)
            ->withPivot(['id', 'store_id', 'assigned_by', 'assigned_at', 'synced_at', 'deleted_at'])
            ->wherePivotNull('deleted_at')
            ->withTimestamps();
    }
}
