<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $today = $now->toDateString();

        DB::transaction(function () use ($now, $today) {
            // 1. Store
            $storeId = DB::table('stores')
                ->where('store_code', 'STORE-001')
                ->value('id');

            if (! $storeId) {
                $storeId = (string) Str::uuid();
                DB::table('stores')->insert([
                    'id' => $storeId,
                    'store_code' => 'STORE-001',
                    'name' => 'Belaro Store',
                    'address' => 'Irosin, Sorsogon',
                    'phone' => '0946-768-1275',
                    'email' => 'belaroivan17@gmail.com',
                    'tin' => null,
                    'is_vat_registered' => false,
                    'is_active' => true,
                    'synced_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 2. Roles
            $roleDefinitions = [
                [
                    'code' => 'admin',
                    'name' => 'Admin',
                    'description' => 'Full store management access.',
                ],
                [
                    'code' => 'cashier',
                    'name' => 'Cashier',
                    'description' => 'Standard POS sales and daily operations access.',
                ],
            ];

            $roleIds = [];
            foreach ($roleDefinitions as $role) {
                $roleId = DB::table('roles')
                    ->where('store_id', $storeId)
                    ->where('code', $role['code'])
                    ->value('id');

                if (! $roleId) {
                    $roleId = (string) Str::uuid();
                    DB::table('roles')->insert([
                        'id' => $roleId,
                        'store_id' => $storeId,
                        'code' => $role['code'],
                        'name' => $role['name'],
                        'description' => $role['description'],
                        'is_active' => true,
                        'synced_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $roleIds[$role['code']] = $roleId;
            }

            // 3. Users
            $adminUserId = DB::table('users')
                ->where('email', 'belaroivan17@gmail.com')
                ->value('id');

            if (! $adminUserId) {
                $adminUserId = (string) Str::uuid();
                DB::table('users')->insert([
                    'id' => $adminUserId,
                    'name' => 'John Ivan Belaro',
                    'username' => 'ivan.belaro',
                    'email' => 'belaroivan17@gmail.com',
                    'email_verified_at' => $now,
                    'password' => Hash::make('password123'),
                    'is_active' => true,
                    'synced_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $regularUserId = DB::table('users')
                ->where('email', 'test@example.com')
                ->value('id');

            if (! $regularUserId) {
                $regularUserId = (string) Str::uuid();
                DB::table('users')->insert([
                    'id' => $regularUserId,
                    'name' => 'Test User',
                    'username' => 'cashier',
                    'email' => 'test@example.com',
                    'email_verified_at' => $now,
                    'password' => Hash::make('password123'),
                    'is_active' => true,
                    'synced_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 4. Personnels
            $adminPersonnelId = DB::table('personnels')
                ->where('store_id', $storeId)
                ->where('employee_code', 'EMP-001')
                ->value('id');

            if (! $adminPersonnelId) {
                $adminPersonnelId = (string) Str::uuid();
                DB::table('personnels')->insert([
                    'id' => $adminPersonnelId,
                    'store_id' => $storeId,
                    'user_id' => $adminUserId,
                    'employee_code' => 'EMP-001',
                    'first_name' => 'John Ivan',
                    'middle_name' => 'Balaoro',
                    'last_name' => 'Belaro',
                    'phone' => '0946-768-1275',
                    'address' => 'Irosin, Sorsogon',
                    'hired_at' => $today,
                    'is_active' => true,
                    'synced_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $regularPersonnelId = DB::table('personnels')
                ->where('store_id', $storeId)
                ->where('employee_code', 'EMP-002')
                ->value('id');

            if (! $regularPersonnelId) {
                $regularPersonnelId = (string) Str::uuid();
                DB::table('personnels')->insert([
                    'id' => $regularPersonnelId,
                    'store_id' => $storeId,
                    'user_id' => $regularUserId,
                    'employee_code' => 'EMP-002',
                    'first_name' => 'Test',
                    'middle_name' => null,
                    'last_name' => 'User',
                    'phone' => null,
                    'address' => null,
                    'hired_at' => $today,
                    'is_active' => true,
                    'synced_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 5. Personnel Role Assignments
            $assignments = [
                [
                    'personnel_id' => $adminPersonnelId,
                    'role_id' => $roleIds['admin'],
                ],
                [
                    'personnel_id' => $regularPersonnelId,
                    'role_id' => $roleIds['cashier'],
                ],
            ];

            foreach ($assignments as $assignment) {
                $exists = DB::table('personnel_roles')
                    ->where('personnel_id', $assignment['personnel_id'])
                    ->where('role_id', $assignment['role_id'])
                    ->exists();

                if (! $exists) {
                    DB::table('personnel_roles')->insert([
                        'id' => (string) Str::uuid(),
                        'store_id' => $storeId,
                        'personnel_id' => $assignment['personnel_id'],
                        'role_id' => $assignment['role_id'],
                        'assigned_by' => $adminPersonnelId,
                        'assigned_at' => $now,
                        'synced_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }
}
