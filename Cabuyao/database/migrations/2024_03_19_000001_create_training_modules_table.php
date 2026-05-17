<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('training_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->text('content');
            $table->string('duration')->nullable();
            $table->integer('order')->default(0);
            $table->boolean('has_quiz')->default(false);
            $table->boolean('has_exercise')->default(false);
            $table->integer('time_spent')->default(0);
            $table->boolean('is_completed')->default(false);
            $table->boolean('is_current')->default(false);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('training_modules');
    }
}; 