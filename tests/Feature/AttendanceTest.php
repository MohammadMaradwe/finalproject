<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_check_in_and_check_out(): void
    {
        $user = User::factory()->employee()->create();
        Employee::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/attendance/check-in')
            ->assertStatus(201)
            ->assertJsonPath('attendance.check_in', fn ($v) => $v !== null);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/attendance/check-out')
            ->assertOk()
            ->assertJsonPath('attendance.check_out', fn ($v) => $v !== null);
    }

    public function test_duplicate_check_in_is_rejected(): void
    {
        $user = User::factory()->employee()->create();
        Employee::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')->postJson('/api/attendance/check-in')->assertStatus(201);
        $this->actingAs($user, 'sanctum')->postJson('/api/attendance/check-in')->assertStatus(422);
    }

    public function test_check_out_without_check_in_is_rejected(): void
    {
        $user = User::factory()->employee()->create();
        Employee::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/attendance/check-out')
            ->assertStatus(422);
    }
}
