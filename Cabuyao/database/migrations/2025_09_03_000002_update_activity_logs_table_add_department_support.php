<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('activity_logs', 'user_id')) {
                $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            }
            if (!Schema::hasColumn('activity_logs', 'action')) {
                $table->string('action')->nullable();
            }
            if (!Schema::hasColumn('activity_logs', 'module')) {
                $table->string('module')->nullable();
            }
            if (!Schema::hasColumn('activity_logs', 'description')) {
                $table->text('description')->nullable();
            }
            if (!Schema::hasColumn('activity_logs', 'department_id')) {
                $table->foreignId('department_id')->nullable()->constrained()->onDelete('cascade');
            }
            if (!Schema::hasColumn('activity_logs', 'old_values')) {
                $table->json('old_values')->nullable();
            }
            if (!Schema::hasColumn('activity_logs', 'new_values')) {
                $table->json('new_values')->nullable();
            }
            if (!Schema::hasColumn('activity_logs', 'ip_address')) {
                $table->string('ip_address')->nullable();
            }
            if (!Schema::hasColumn('activity_logs', 'user_agent')) {
                $table->text('user_agent')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['department_id']);
            $table->dropColumn(['user_id', 'action', 'module', 'description', 'department_id', 'old_values', 'new_values', 'ip_address', 'user_agent']);
        });
    }
};

