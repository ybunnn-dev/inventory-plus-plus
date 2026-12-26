<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_pricings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignUuid('tax_type_id')->nullable()->constrained('tax_types')->restrictOnDelete();
            $table->decimal('selling_price', 12, 2);
            $table->boolean('is_latest')->default(true)->index();
            $table->timestamp('effective_from')->useCurrent()->index();
            $table->timestamp('effective_to')->nullable();
            $table->foreignUuid('set_by')->nullable()->constrained('personnels')->nullOnDelete();
            $table->string('reason')->nullable(); // e.g., Supplier increase, promo, adjustment
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['store_id', 'product_id', 'is_latest']);
            $table->index(['store_id', 'product_id', 'effective_from']);
        });

        // Enforces a single active is_latest row per product on PostgreSQL / SQLite.
        // MySQL/MariaDB does not support partial unique indexes, so enforce it in transactions.
        $driver = DB::getDriverName();
        if (in_array($driver, ['pgsql', 'sqlite'], true)) {
            $truth = $driver === 'sqlite' ? '1' : 'true';
            DB::statement(
                "CREATE UNIQUE INDEX product_pricings_single_latest_idx
                 ON product_pricings (store_id, product_id)
                 WHERE is_latest = {$truth} AND deleted_at IS NULL"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_pricings');
    }
};
