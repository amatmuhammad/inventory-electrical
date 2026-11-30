<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('borrow_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tool_id')->constrained('electrical_tools')->restrictOnDelete();
            $table->foreignUuid('borrower_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('purpose_location', 255);
            $table->dateTime('borrowed_at');
            $table->dateTime('return_due_at');
            $table->dateTime('returned_at')->nullable();
            $table->enum('status', ['BORROWED', 'RETURNED', 'OVERDUE'])->default('BORROWED');
            $table->enum('return_condition', ['GOOD', 'DAMAGED', 'LOST'])->nullable();
            $table->text('return_photo_path')->nullable();
            $table->text('return_notes')->nullable();
            $table->foreignUuid('returned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reminded_h1_at')->nullable();
            $table->dateTime('reminded_h0_at')->nullable();
            $table->dateTime('reminded_overdue_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'return_due_at'], 'idx_borrow_scheduler');
            $table->index(['borrower_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrow_transactions');
    }
};
