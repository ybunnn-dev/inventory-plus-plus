<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('refund_id')->constrained('refunds')->restrictOnDelete();
            $table->foreignUuid('sale_item_id')->constrained('sale_items')->restrictOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->restrictOnDelete();
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('unit_cost', 12, 2); // copied from sale_items for COGS reversal
            $table->decimal('vatable_amount', 12, 2)->default(0.00);
            $table->decimal('vat_amount', 12, 2)->default(0.00);
            $table->decimal('vat_exempt_amount', 12, 2)->default(0.00);
            $table->decimal('zero_rated_amount', 12, 2)->default(0.00);
            $table->decimal('line_refund_total', 12, 2);
            $table->boolean('restock')->default(true); // false if damaged/expired
            $table->text('condition_note')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['store_id', 'refund_id']);
            $table->index(['store_id', 'sale_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_items');
    }
};
