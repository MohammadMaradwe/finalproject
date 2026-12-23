<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_employee(): void
    {
        $manager = User::factory()->manager()->create();
        $dept = Department::factory()->create();

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/employees', [
                'department_id' => $dept->id,
                'first_name' => 'Sara',
                'last_name' => 'Nasser',
                'email' => 'sara@ems.test',
                'job_title' => 'QA Engineer',
            ])
            ->assertStatus(201)
            ->assertJsonPath('employee.full_name', 'Sara Nasser');
    }

    public function test_employee_role_cannot_create_employee(): void
    {
        $employee = User::factory()->employee()->create();

        $this->actingAs($employee, 'sanctum')
            ->postJson('/api/employees', [
                'first_name' => 'X',
                'last_name' => 'Y',
                'email' => 'xy@ems.test',
            ])
            ->assertStatus(403);
    }

    public function test_employees_can_be_searched_by_name(): void
    {
        $admin = User::factory()->admin()->create();
        Employee::factory()->create(['first_name' => 'Omar', 'last_name' => 'Khaled']);
        Employee::factory()->create(['first_name' => 'Lina', 'last_name' => 'Saleh']);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/employees?search=Omar')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_employees_can_be_filtered_by_department(): void
    {
        $admin = User::factory()->admin()->create();
        $dept = Department::factory()->create();
        Employee::factory()->create(['department_id' => $dept->id]);
        Employee::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/employees?department_id={$dept->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_employee_can_be_updated_and_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = Employee::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/employees/{$employee->id}", ['job_title' => 'Lead'])
            ->assertOk()
            ->assertJsonPath('employee.job_title', 'Lead');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/employees/{$employee->id}")
            ->assertOk();

        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
    }
}
