<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ActivityLog;
use App\Models\User;
use Carbon\Carbon;

class ActivityLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first user or create one if none exists
        $user = User::first();
        if (!$user) {
            $user = User::create([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => bcrypt('password'),
            ]);
        }

        // Create activities for different time periods
        $activities = [
            // Today's activities
            [
                'user_id' => $user->id,
                'action' => 'created',
                'module' => 'training',
                'description' => 'Created new training module: Safety Procedures',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $user->id,
                'action' => 'updated',
                'module' => 'user',
                'description' => 'Updated user profile information',
                'created_at' => now()->subHours(2),
                'updated_at' => now()->subHours(2),
            ],
            [
                'user_id' => $user->id,
                'action' => 'enrolled',
                'module' => 'training',
                'description' => 'Enrolled in Fire Safety Training',
                'created_at' => now()->subHours(5),
                'updated_at' => now()->subHours(5),
            ],
            
            // Yesterday's activities
            [
                'user_id' => $user->id,
                'action' => 'completed',
                'module' => 'training',
                'description' => 'Completed Basic Safety Training module',
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ],
            [
                'user_id' => $user->id,
                'action' => 'created',
                'module' => 'department',
                'description' => 'Created new department: Engineering',
                'created_at' => now()->subDay()->subHours(3),
                'updated_at' => now()->subDay()->subHours(3),
            ],
            
            // This week's activities
            [
                'user_id' => $user->id,
                'action' => 'updated',
                'module' => 'training',
                'description' => 'Updated training materials for HR Policies',
                'created_at' => now()->subDays(3),
                'updated_at' => now()->subDays(3),
            ],
            [
                'user_id' => $user->id,
                'action' => 'assigned',
                'module' => 'training',
                'description' => 'Assigned training to 5 employees',
                'created_at' => now()->subDays(5),
                'updated_at' => now()->subDays(5),
            ],
            
            // This month's activities
            [
                'user_id' => $user->id,
                'action' => 'created',
                'module' => 'exam',
                'description' => 'Created new exam: Workplace Safety Assessment',
                'created_at' => now()->subDays(10),
                'updated_at' => now()->subDays(10),
            ],
            [
                'user_id' => $user->id,
                'action' => 'completed',
                'module' => 'training',
                'description' => 'Completed Advanced Safety Training',
                'created_at' => now()->subDays(15),
                'updated_at' => now()->subDays(15),
            ],
            [
                'user_id' => $user->id,
                'action' => 'updated',
                'module' => 'user',
                'description' => 'Updated employee contact information',
                'created_at' => now()->subDays(20),
                'updated_at' => now()->subDays(20),
            ],
        ];

        foreach ($activities as $activity) {
            ActivityLog::create($activity);
        }

        $this->command->info('Created ' . count($activities) . ' activity logs');
    }
}