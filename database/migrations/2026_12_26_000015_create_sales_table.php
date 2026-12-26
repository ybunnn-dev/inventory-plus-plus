<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('invoice_series_id')->nullable()->constrained('invoice_series')->restrictOnDelete();
            $table->string('invoice_number', 30)->nullable(); // e.g., 0000001
            $table->foreignUuid('cashier_id')->constrained('personnels')->restrictOnDelete();
            $table->foreignUuid('credit_customer_id')->nullable()->constrained('credit_customers')->restrictOnDelete();
            $table->foreignUuid('vat_rate_id')->nullable()->constrained('vat_rates')->restrictOnDelete();
            $table->decimal('vat_rate_snapshot', 5, 4)->default(0.0000);
            $table->decimal('vatable_sales', 12, 2)->default(0.00);
            $table->decimal('vat_amount', 12, 2)->default(0.00);
            $table->decimal('vat_exempt_sales', 12, 2)->default(0.00);
            $table->decimal('zero_rated_sales', 12, 2)->default(0.00);
            $table->decimal('subtotal_amount', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->decimal('total_cost', 14, 2)->default(0.00); // COGS snapshot
            $table->decimal('amount_tendered', 12, 2)->default(0.00);
            $table->decimal('change_amount', 12, 2)->default(0.00);
            $table->string('payment_status', 20)->default('paid')->index(); // paid, partial, unpaid
            $table->string('status', 25)->default('completed')->index(); // completed, partially_refunded, refunded, voided
            $table->timestamp('sold_at')->useCurrent()->index();
            $table->text('notes')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['store_id', 'invoice_number']);
            $table->index(['store_id', 'sold_at', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
