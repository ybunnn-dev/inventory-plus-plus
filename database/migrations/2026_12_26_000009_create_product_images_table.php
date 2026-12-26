<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('filename')->nullable();
            $table->string('mime_type', 100); // image/jpeg, image/png, image/webp
            $table->unsignedInteger('size_bytes')->default(0);
            $table->string('checksum', 64)->nullable()->index(); // SHA-256 to skip unchanged blobs on sync
            $table->boolean('is_primary')->default(true);
            $table->binary('image_data');
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['product_id', 'is_primary']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE product_images MODIFY image_data MEDIUMBLOB NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
