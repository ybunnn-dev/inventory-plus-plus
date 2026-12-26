<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_batches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->restrictOnDelete();
            $table->string('reference_no', 60)->nullable()->index(); // e.g., PO-094, BATCH-001
            $table->string('supplier_name', 150)->nullable();
            $table->integer('quantity_received');
            $table->integer('quantity_remaining');
            $table->decimal('unit_cost', 12, 2);
            $table->decimal('total_cost', 14, 2);
            $table->date('expiry_date')->nullable();
            $table->timestamp('received_at')->useCurrent()->index();
            $table->foreignUuid('recorded_by')->nullable()->constrained('personnels')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active')->index(); // active, depleted, voided
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['store_id', 'product_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_batches');
    }
};
