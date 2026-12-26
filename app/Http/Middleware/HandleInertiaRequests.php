<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => function () use ($request) {
                    $user =$request->user();

                    if (! $user) {
                        return null;
                    }

                    $personnel = DB::table('personnels')
                        ->join('stores', 'stores.id', '=', 'personnels.store_id')
                        ->where('personnels.user_id', $user->id)
                        ->whereNull('personnels.deleted_at')
                        ->whereNull('stores.deleted_at')
                        ->select([
                            'personnels.id as personnel_id',
                            'personnels.employee_code',
                            'stores.id as store_id',
                            'stores.store_code',
                            'stores.name as store_name',
                            'stores.is_vat_registered',
                        ])
                        ->first();

                    $roles =$personnel
                        ? DB::table('personnel_roles')
                            ->join('roles', 'roles.id', '=', 'personnel_roles.role_id')
                            ->where('personnel_roles.personnel_id', $personnel->personnel_id)
                            ->whereNull('personnel_roles.deleted_at')
                            ->whereNull('roles.deleted_at')
                            ->orderBy('personnel_roles.assigned_at')
                            ->pluck('roles.name')
                            ->values()
                            ->all()
                        : [];

                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'username' => $user->username,
                        'email' => $user->email,
                        'employee_code' => $personnel?->employee_code,
                        'roles' => $roles,
                        'primary_role' => $roles[0] ?? 'User',
                        'store' => $personnel ? [
                            'id' => $personnel->store_id,
                            'code' => $personnel->store_code,
                            'name' => $personnel->store_name,
                            'is_vat_registered' => (bool) $personnel->is_vat_registered,
                        ] : null,
                    ];
                },
            ],
        ];
    }
}
