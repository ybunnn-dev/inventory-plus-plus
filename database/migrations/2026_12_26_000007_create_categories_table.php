<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('sku_prefix', 10)->nullable(); // e.g., NDL, BEV, COF
            $table->boolean('is_active')->default(true);
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['store_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
