<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_users(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(3)->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_admin_can_create_user(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/users', [
                'name' => 'New User',
                'email' => 'new@ems.test',
                'password' => 'password',
                'role' => 'employee',
            ])
            ->assertStatus(201)
            ->assertJsonPath('user.email', 'new@ems.test');

        $this->assertDatabaseHas('users', ['email' => 'new@ems.test', 'role' => 'employee']);
    }

    public function test_create_user_validates_input(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/users', ['name' => 'X'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password', 'role']);
    }

    public function test_non_admin_cannot_manage_users(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/users')
            ->assertStatus(403);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/users/{$admin->id}")
            ->assertStatus(422);
    }
}
