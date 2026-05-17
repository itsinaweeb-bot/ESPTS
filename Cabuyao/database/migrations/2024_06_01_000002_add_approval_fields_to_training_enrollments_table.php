<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('training_enrollments', function (Blueprint $table) {
            $table->timestamp('approved_at')->nullable()->after('status');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users');
        });
    }

    public function down()
    {
        Schema::table('training_enrollments', function (Blueprint $table) {
            $table->dropColumn(['approved_at', 'approved_by']);
        });
    }
}; 