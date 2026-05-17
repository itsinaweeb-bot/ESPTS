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
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('training_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('title');
            $table->enum('type', ['training_completion', 'manual'])->default('training_completion');
            $table->string('file_path')->nullable(); // For PDF certificates
            $table->datetime('issued_date');
            $table->foreignId('issued_by')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('status', ['active', 'revoked'])->default('active');
            $table->json('metadata')->nullable(); // For additional certificate data
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->index(['training_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
