<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_modules', function (Blueprint $table) {
            if (!Schema::hasColumn('training_modules', 'is_priority')) {
                $table->boolean('is_priority')->default(false)->after('order');
            }
        });

        // Ensure duration is stored as integer minutes
        Schema::table('training_modules', function (Blueprint $table) {
            try {
                $table->unsignedInteger('duration')->nullable(false)->change();
            } catch (\Throwable $e) {
                // Some drivers (like SQLite) don't support change(); skip silently
            }
        });
    }

    public function down(): void
    {
        Schema::table('training_modules', function (Blueprint $table) {
            if (Schema::hasColumn('training_modules', 'is_priority')) {
                $table->dropColumn('is_priority');
            }
        });

        Schema::table('training_modules', function (Blueprint $table) {
            try {
                $table->string('duration')->nullable()->change();
            } catch (\Throwable $e) {
                // Ignore if not supported
            }
        });
    }
};
