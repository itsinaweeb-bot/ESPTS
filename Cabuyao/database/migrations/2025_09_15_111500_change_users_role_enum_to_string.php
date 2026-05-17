<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Convert enum to string to avoid future enum lock-in
            $table->string('role', 50)->default('employee')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Revert back to enum if needed
            $table->enum('role', ['hr_admin', 'hr_head', 'hr_coordinator', 'employee'])->default('employee')->change();
        });
    }
};


