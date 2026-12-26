<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('sale_id')->constrained('sales')->restrictOnDelete();
            $table->string('refund_number', 30); // e.g., REF-0000001
            $table->foreignUuid('processed_by')->constrained('personnels')->restrictOnDelete();
            $table->foreignUuid('approved_by')->nullable()->constrained('personnels')->nullOnDelete();
            $table->string('refund_method', 30); // cash, gcash, credit_reversal
            $table->decimal('vatable_amount', 12, 2)->default(0.00);
            $table->decimal('vat_amount', 12, 2)->default(0.00);
            $table->decimal('vat_exempt_amount', 12, 2)->default(0.00);
            $table->decimal('zero_rated_amount', 12, 2)->default(0.00);
            $table->decimal('total_refund_amount', 12, 2);
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('completed')->index(); // pending, completed, voided
            $table->timestamp('refunded_at')->useCurrent()->index();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['store_id', 'refund_number']);
            $table->index(['store_id', 'sale_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
