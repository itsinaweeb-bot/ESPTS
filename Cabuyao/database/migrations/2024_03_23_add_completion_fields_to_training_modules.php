<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('training_modules', function (Blueprint $table) {
            $table->foreignId('completed_by')->nullable()->after('is_completed')->constrained('users');
            $table->timestamp('completed_at')->nullable()->after('completed_by');
        });
    }

    public function down()
    {
        Schema::table('training_modules', function (Blueprint $table) {
            $table->dropForeign(['completed_by']);
            $table->dropColumn(['completed_by', 'completed_at']);
        });
    }
}; 