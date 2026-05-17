<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('training_modules', function (Blueprint $table) {
            $table->enum('module_type', ['video', 'reading', 'interactive', 'assessment', 'exercise', 'discussion'])->default('reading')->after('description');
            $table->enum('difficulty_level', ['beginner', 'intermediate', 'advanced'])->default('beginner')->after('module_type');
            $table->json('learning_objectives')->nullable()->after('difficulty_level');
            $table->json('prerequisites')->nullable()->after('learning_objectives');
            $table->json('tags')->nullable()->after('prerequisites');
            $table->string('thumbnail_path')->nullable()->after('tags');
            $table->text('completion_criteria')->nullable()->after('thumbnail_path');
            $table->boolean('has_discussion')->default(false)->after('completion_criteria');
            $table->boolean('has_poll')->default(false)->after('has_discussion');
            $table->integer('min_completion_time')->nullable()->after('has_poll');
            $table->integer('max_completion_time')->nullable()->after('min_completion_time');
        });
    }

    public function down()
    {
        Schema::table('training_modules', function (Blueprint $table) {
            $table->dropColumn([
                'module_type',
                'difficulty_level', 
                'learning_objectives',
                'prerequisites',
                'tags',
                'thumbnail_path',
                'completion_criteria',
                'has_discussion',
                'has_poll',
                'min_completion_time',
                'max_completion_time'
            ]);
        });
    }
};









