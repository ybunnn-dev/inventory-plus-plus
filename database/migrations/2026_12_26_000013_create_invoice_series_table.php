<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_series', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->string('series_name', 80)->nullable(); // e.g., Booklet 1, Counter 1
            $table->string('prefix', 20)->nullable(); // optional prefix, e.g., SI-
            $table->unsignedInteger('start_number'); // e.g., 1 -> 0000001
            $table->unsignedInteger('end_number'); // e.g., 5000 -> 0005000
            $table->unsignedInteger('current_number')->default(0); // last issued number
            $table->unsignedTinyInteger('padding_length')->default(7);
            $table->string('status', 20)->default('active')->index(); // active, exhausted, inactive
            $table->foreignUuid('assigned_to')->nullable()->constrained('personnels')->nullOnDelete();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['store_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_series');
    }
};
