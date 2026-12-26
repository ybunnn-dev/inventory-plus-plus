<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('sale_id')->constrained('sales')->restrictOnDelete();
            $table->foreignUuid('credit_customer_id')->nullable()->constrained('credit_customers')->restrictOnDelete();
            $table->string('payment_method', 30)->index(); // cash, gcash, maya, bank_transfer, card, credit
            $table->decimal('amount', 12, 2);
            $table->string('reference_no', 100)->nullable(); // e.g., GCash/bank ref
            $table->boolean('is_credit_settlement')->default(false);
            $table->string('status', 20)->default('completed')->index(); // completed, voided, refunded
            $table->foreignUuid('received_by')->nullable()->constrained('personnels')->nullOnDelete();
            $table->timestamp('paid_at')->useCurrent()->index();
            $table->text('notes')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['store_id', 'sale_id']);
            $table->index(['store_id', 'credit_customer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_payments');
    }
};
