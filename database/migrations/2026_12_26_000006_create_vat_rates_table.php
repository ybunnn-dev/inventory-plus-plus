<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vat_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->nullable()->constrained('stores')->restrictOnDelete();
            $table->string('code', 40); // e.g., PH-VAT-12, NON-VAT-0
            $table->string('name', 100);
            $table->decimal('rate', 5, 4); // e.g., 0.1200 for 12%
            $table->string('status', 20)->default('active')->index(); // active, inactive, scheduled, expired
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('description')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['store_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vat_rates');
    }
};
