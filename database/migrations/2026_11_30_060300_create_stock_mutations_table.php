<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_mutations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('container_item_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['IN', 'OUT', 'ADJUSTMENT'])->index();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('before_stock');
            $table->unsignedInteger('after_stock');
            $table->string('rack_location_from', 50)->nullable();
            $table->string('rack_location_to', 50)->nullable();
            $table->string('purpose', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignUuid('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['container_item_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_mutations');
    }
};
