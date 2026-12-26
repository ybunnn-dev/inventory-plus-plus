<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->string('customer_code', 40)->nullable();
            $table->string('full_name', 150);
            $table->string('nickname', 80)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->decimal('credit_limit', 12, 2)->default(0.00);
            $table->decimal('current_balance', 12, 2)->default(0.00);
            $table->boolean('is_allowed_credit')->default(true)->index();
            $table->string('status', 20)->default('active')->index(); // active, suspended, blocked
            $table->foreignUuid('approved_by')->nullable()->constrained('personnels')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['store_id', 'customer_code']);
            $table->index(['store_id', 'full_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_customers');
    }
};
