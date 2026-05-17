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
        Schema::table('training_modules', function (Blueprint $table) {
            // Remove quiz-related columns
            $table->dropColumn(['has_quiz']);
            
            // Add exam-related columns
            $table->foreignId('exam_id')->nullable()->after('is_priority')->constrained('exams')->onDelete('set null');
            $table->boolean('has_exam')->default(false)->after('exam_id');
            $table->enum('module_content_type', ['info', 'exam', 'both'])->default('info')->after('has_exam');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('training_modules', function (Blueprint $table) {
            // Restore quiz-related columns
            $table->boolean('has_quiz')->default(false)->after('is_priority');
            
            // Remove exam-related columns
            $table->dropColumn(['exam_id', 'has_exam', 'module_content_type']);
        });
    }
};
