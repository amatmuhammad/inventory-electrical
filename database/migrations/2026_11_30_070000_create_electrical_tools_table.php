<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('electrical_tools', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('tool_code', 50)->unique();
            $table->string('tool_name', 150);
            $table->string('brand_model', 100)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->string('category', 100)->nullable()->index();
            $table->unsignedInteger('total_stock')->default(0);
            $table->unsignedInteger('available_stock')->default(0);
            $table->enum('status', ['AVAILABLE', 'MAINTENANCE', 'RETIRED'])->default('AVAILABLE')->index();
            $table->date('next_calibration_date')->nullable();
            $table->text('image_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'tool_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('electrical_tools');
    }
};
