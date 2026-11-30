<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->string('module', 50)->nullable()->after('event')->index();
            $table->string('ip_address', 45)->nullable()->after('module');
            $table->text('user_agent')->nullable()->after('ip_address');
            $table->boolean('is_cross_division')->default(false)->after('user_agent')->index();
        });
    }

    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->dropColumn(['module', 'ip_address', 'user_agent', 'is_cross_division']);
        });
    }
};
