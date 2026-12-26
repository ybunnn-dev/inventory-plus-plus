<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('sale_id')->constrained('sales')->restrictOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignUuid('product_pricing_id')->nullable()->constrained('product_pricings')->restrictOnDelete();
            $table->foreignUuid('batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
            $table->string('product_name_snapshot');
            $table->string('sku_snapshot', 60);
            $table->foreignUuid('tax_type_id')->constrained('tax_types')->restrictOnDelete();
            $table->foreignUuid('vat_rate_id')->nullable()->constrained('vat_rates')->restrictOnDelete();
            $table->decimal('vat_rate_snapshot', 5, 4)->default(0.0000);
            $table->integer('quantity');
            $table->integer('refunded_quantity')->default(0);
            $table->decimal('unit_price', 12, 2); // gross price snapshot from product_pricings
            $table->decimal('unit_cost', 12, 2); // locked cost snapshot at sale time
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('vatable_amount', 12, 2)->default(0.00); // net of VAT
            $table->decimal('vat_amount', 12, 2)->default(0.00);
            $table->decimal('vat_exempt_amount', 12, 2)->default(0.00);
            $table->decimal('zero_rated_amount', 12, 2)->default(0.00);
            $table->decimal('line_total', 12, 2);
            $table->decimal('line_cost_total', 14, 2);
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['store_id', 'sale_id']);
            $table->index(['store_id', 'product_id']);
            $table->index(['store_id', 'product_pricing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
