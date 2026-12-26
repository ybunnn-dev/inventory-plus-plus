<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personnel_roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('personnel_id')->constrained('personnels')->cascadeOnDelete();
            $table->foreignUuid('role_id')->constrained('roles')->restrictOnDelete();
            $table->foreignUuid('assigned_by')->nullable()->constrained('personnels')->nullOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['personnel_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel_roles');
    }
};
