<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Salary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_net_salary_accessor_is_computed_correctly(): void
    {
        $salary = Salary::factory()->create([
            'amount' => 1200,
            'bonuses' => 200,
            'deductions' => 100,
        ]);

        // 1200 + 200 - 100 = 1300
        $this->assertEquals(1300, $salary->net_salary);
    }

    public function test_admin_can_create_salary_and_see_net_in_response(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = Employee::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/salaries', [
                'employee_id' => $employee->id,
                'amount' => 1000,
                'bonuses' => 150,
                'deductions' => 50,
            ])
            ->assertStatus(201)
            ->assertJsonPath('salary.net_salary', 1100);
    }

    public function test_employee_cannot_access_salaries(): void
    {
        $employee = User::factory()->employee()->create();

        $this->actingAs($employee, 'sanctum')
            ->getJson('/api/salaries')
            ->assertStatus(403);
    }
}
