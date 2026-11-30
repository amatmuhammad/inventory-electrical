<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('containers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('container_number', 50)->unique();
            $table->string('seal_number', 50)->nullable();
            $table->dateTime('arrival_date');
            $table->string('supplier_name', 150)->nullable();
            $table->string('delivery_note_number', 100)->nullable();
            $table->text('manifest_doc_path')->nullable();
            $table->enum('status', ['DRAFT', 'VERIFIED', 'COMPLETED'])->default('DRAFT')->index();
            $table->text('notes')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'arrival_date']);
        });

        Schema::create('container_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('container_id')->constrained()->cascadeOnDelete();
            $table->string('sku_code', 50);
            $table->string('item_name', 150);
            $table->string('category', 100)->nullable();
            $table->unsignedInteger('quantity_initial');
            $table->unsignedInteger('quantity_current');
            $table->string('unit', 20)->default('pcs');
            $table->string('rack_location', 50)->nullable()->index();
            $table->text('condition_note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['container_id', 'sku_code']);
            $table->index(['item_name', 'sku_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('container_items');
        Schema::dropIfExists('containers');
    }
};
