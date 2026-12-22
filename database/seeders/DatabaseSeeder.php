<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Salary;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /* ---------------------------- Users ---------------------------- */
        $admin = User::updateOrCreate(
            ['email' => 'admin@ems.test'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $manager = User::updateOrCreate(
            ['email' => 'manager@ems.test'],
            [
                'name' => 'Dana Manager',
                'password' => Hash::make('password'),
                'role' => 'manager',
                'status' => 'active',
            ]
        );

        $employeeUser = User::updateOrCreate(
            ['email' => 'employee@ems.test'],
            [
                'name' => 'Omar Employee',
                'password' => Hash::make('password'),
                'role' => 'employee',
                'status' => 'active',
            ]
        );

        /* ------------------------- Departments ------------------------- */
        $engineering = Department::updateOrCreate(
            ['name' => 'Engineering'],
            ['description' => 'Software engineering department', 'manager_id' => $manager->id]
        );

        $hr = Department::updateOrCreate(
            ['name' => 'Human Resources'],
            ['description' => 'HR department', 'manager_id' => $manager->id]
        );

        /* -------------------------- Employees -------------------------- */
        $omar = Employee::updateOrCreate(
            ['email' => 'omar@ems.test'],
            [
                'user_id' => $employeeUser->id,
                'department_id' => $engineering->id,
                'first_name' => 'Omar',
                'last_name' => 'Khaled',
                'phone' => '0790000001',
                'address' => 'Amman, Jordan',
                'job_title' => 'Backend Developer',
                'hire_date' => '2024-01-15',
            ]
        );

        $lina = Employee::updateOrCreate(
            ['email' => 'lina@ems.test'],
            [
                'department_id' => $hr->id,
                'first_name' => 'Lina',
                'last_name' => 'Saleh',
                'phone' => '0790000002',
                'address' => 'Irbid, Jordan',
                'job_title' => 'HR Specialist',
                'hire_date' => '2023-06-01',
            ]
        );

        /* --------------------------- Salaries -------------------------- */
        Salary::updateOrCreate(
            ['employee_id' => $omar->id],
            ['amount' => 1200, 'bonuses' => 200, 'deductions' => 100, 'effective_date' => '2024-01-15']
        );

        Salary::updateOrCreate(
            ['employee_id' => $lina->id],
            ['amount' => 900, 'bonuses' => 100, 'deductions' => 50, 'effective_date' => '2023-06-01']
        );

        /* ---------------------------- Leaves --------------------------- */
        Leave::updateOrCreate(
            ['employee_id' => $omar->id, 'start_date' => '2026-01-05'],
            [
                'description' => 'Family trip',
                'end_date' => '2026-01-08',
                'status' => 'pending',
            ]
        );

        /* -------------------------- Attendance ------------------------- */
        Attendance::updateOrCreate(
            ['employee_id' => $omar->id, 'date' => now()->toDateString()],
            [
                'check_in' => now()->setTime(8, 55),
                'check_out' => now()->setTime(17, 0),
                'status' => 'present',
            ]
        );
    }
}
