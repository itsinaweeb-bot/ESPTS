<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Create HR Admin
        $admin = User::create([
            'name' => 'HR Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'hr_admin',
            'is_approved' => true,
        ]);

        // Create some initial departments
        $departments = [
            [
                'name' => 'Human Resources',
                'description' => 'HR Department',
                'status' => 'approved',
                'created_by' => $admin->id,
                'approved_by' => $admin->id,
            ],
            [
                'name' => 'Information Technology',
                'description' => 'IT Department',
                'status' => 'approved',
                'created_by' => $admin->id,
                'approved_by' => $admin->id,
            ],
            [
                'name' => 'Finance',
                'description' => 'Finance Department',
                'status' => 'approved',
                'created_by' => $admin->id,
                'approved_by' => $admin->id,
            ],
        ];

        foreach ($departments as $department) {
            Department::create($department);
        }
    }
}
