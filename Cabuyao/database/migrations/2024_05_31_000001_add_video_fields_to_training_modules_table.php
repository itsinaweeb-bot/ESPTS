<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('training_modules', function (Blueprint $table) {
            $table->string('video_link')->nullable()->after('has_exercise');
            $table->boolean('video_viewable')->default(true)->after('video_link');
            $table->boolean('video_downloadable')->default(true)->after('video_viewable');
        });
    }

    public function down()
    {
        Schema::table('training_modules', function (Blueprint $table) {
            $table->dropColumn(['video_link', 'video_viewable', 'video_downloadable']);
        });
    }
}; 