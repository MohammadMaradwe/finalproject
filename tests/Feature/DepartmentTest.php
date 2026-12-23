<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_authenticated_user_can_list_departments(): void
    {
        $employee = User::factory()->employee()->create();
        Department::factory()->count(2)->create();

        $this->actingAs($employee, 'sanctum')
            ->getJson('/api/departments')
            ->assertOk();
    }

    public function test_admin_can_create_department_and_assign_manager(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/departments', [
                'name' => 'Engineering',
                'description' => 'Eng dept',
                'manager_id' => $manager->id,
            ])
            ->assertStatus(201)
            ->assertJsonPath('department.manager_id', $manager->id);

        $this->assertDatabaseHas('departments', ['name' => 'Engineering', 'manager_id' => $manager->id]);
    }

    public function test_manager_cannot_create_department(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/departments', ['name' => 'X'])
            ->assertStatus(403);
    }
}
