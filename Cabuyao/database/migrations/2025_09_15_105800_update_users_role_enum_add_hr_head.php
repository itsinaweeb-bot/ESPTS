<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ensure MySQL enum includes 'hr_head'
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('hr_admin','hr_head','hr_coordinator','employee') NOT NULL DEFAULT 'employee'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original enum without 'hr_head'
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('hr_admin','hr_coordinator','employee') NOT NULL DEFAULT 'employee'");
    }
};


