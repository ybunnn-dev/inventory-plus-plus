<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignUuid('batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
            $table->string('type', 20)->index(); // stock_in, sale, refund, stock_out, adjustment
            $table->integer('qty_change'); // signed: +24, -3
            $table->integer('balance_after');
            $table->decimal('unit_cost', 12, 2);
            $table->decimal('total_cost', 14, 2);
            $table->decimal('avg_cost_after', 12, 2)->nullable();
            $table->string('reference_type', 40)->nullable(); // product_batch, sale_item, refund_item, manual
            $table->uuid('reference_id')->nullable()->index();
            $table->string('reference', 60)->nullable(); // e.g., PO-094, 0000001, ADJ-019
            $table->text('note')->nullable();
            $table->foreignUuid('recorded_by')->nullable()->constrained('personnels')->nullOnDelete();
            $table->timestamp('occurred_at')->useCurrent()->index();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['store_id', 'product_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
