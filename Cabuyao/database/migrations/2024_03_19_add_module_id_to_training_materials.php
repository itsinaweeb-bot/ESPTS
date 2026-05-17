<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('training_materials', function (Blueprint $table) {
            $table->foreignId('module_id')->nullable()->after('training_id')
                  ->constrained('training_modules')->onDelete('cascade');
            $table->boolean('is_video')->default(false)->after('file_size');
        });
    }

    public function down()
    {
        Schema::table('training_materials', function (Blueprint $table) {
            $table->dropForeign(['module_id']);
            $table->dropColumn(['module_id', 'is_video']);
        });
    }
}; 