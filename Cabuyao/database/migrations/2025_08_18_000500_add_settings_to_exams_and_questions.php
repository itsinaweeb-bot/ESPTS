<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->unsignedInteger('time_limit_minutes')->nullable()->after('passing_score');
            $table->unsignedInteger('max_attempts')->nullable()->after('time_limit_minutes');
            $table->boolean('randomize_questions')->default(false)->after('max_attempts');
            $table->unsignedInteger('num_random_questions')->nullable()->after('randomize_questions');
            $table->boolean('shuffle_options')->default(false)->after('num_random_questions');
        });

        Schema::table('exam_questions', function (Blueprint $table) {
            $table->unsignedInteger('points')->default(1)->after('correct_answer');
        });

        if (!Schema::hasColumn('trainings', 'grace_period_days')) {
            Schema::table('trainings', function (Blueprint $table) {
                $table->unsignedInteger('grace_period_days')->nullable()->after('end_date');
            });
        }
    }

    public function down(): void
    {
        Schema::table('exam_questions', function (Blueprint $table) {
            $table->dropColumn('points');
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['time_limit_minutes', 'max_attempts', 'randomize_questions', 'num_random_questions', 'shuffle_options']);
        });

        if (Schema::hasColumn('trainings', 'grace_period_days')) {
            Schema::table('trainings', function (Blueprint $table) {
                $table->dropColumn('grace_period_days');
            });
        }
    }
}; 