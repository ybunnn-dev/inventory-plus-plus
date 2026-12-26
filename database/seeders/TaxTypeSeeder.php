<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TaxTypeSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::transaction(function () use ($now) {$taxTypes = [
                [
                    'code' => 'vatable',
                    'name' => 'VATable',
                    'description' => 'Standard taxable item.',
                ],
                [
                    'code' => 'vat_exempt',
                    'name' => 'VAT-Exempt',
                    'description' => 'Exempt from value-added tax.',
                ],
                [
                    'code' => 'zero_rated',
                    'name' => 'Zero-Rated',
                    'description' => 'Taxable at 0% VAT rate.',
                ],
            ];

            foreach ($taxTypes as $type) {$exists = DB::table('tax_types')
                    ->where('code', $type['code'])
                    ->exists();

                if (! $exists) {
                    DB::table('tax_types')->insert([
                        'id' => (string) Str::uuid(),
                        'code' => $type['code'],
                        'name' => $type['name'],
                        'description' => $type['description'],
                        'is_active' => true,
                        'synced_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $vatExists = DB::table('vat_rates')
                ->whereNull('store_id')
                ->where('code', 'PH-VAT-12')
                ->exists();

            if (! $vatExists) {
                DB::table('vat_rates')->insert([
                    'id' => (string) Str::uuid(),
                    'store_id' => null,
                    'code' => 'PH-VAT-12',
                    'name' => 'Philippine Standard VAT (12%)',
                    'rate' => 0.1200,
                    'status' => 'active',
                    'effective_from' => '2006-02-01',
                    'effective_to' => null,
                    'description' => 'Default global VAT rate when a store is VAT-registered.',
                    'synced_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }
}
