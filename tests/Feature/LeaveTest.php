<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Leave;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_apply_for_leave(): void
    {
        $user = User::factory()->employee()->create();
        Employee::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/leaves', [
                'description' => 'Vacation',
                'start_date' => '2026-03-10',
                'end_date' => '2026-03-12',
            ])
            ->assertStatus(201)
            ->assertJsonPath('leave.status', 'pending')
            ->assertJsonPath('leave.total_days', 3);
    }

    public function test_employee_only_sees_their_own_leaves(): void
    {
        $user = User::factory()->employee()->create();
        $me = Employee::factory()->create(['user_id' => $user->id]);
        Leave::factory()->create(['employee_id' => $me->id]);
        Leave::factory()->create(); // someone else's

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/leaves')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_manager_can_approve_leave(): void
    {
        $manager = User::factory()->manager()->create();
        $leave = Leave::factory()->create(['status' => 'pending']);

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/leaves/{$leave->id}/review", ['status' => 'approved'])
            ->assertOk()
            ->assertJsonPath('leave.status', 'approved');

        $this->assertDatabaseHas('leaves', [
            'id' => $leave->id,
            'status' => 'approved',
            'reviewed_by' => $manager->id,
        ]);
    }

    public function test_already_reviewed_leave_cannot_be_reviewed_again(): void
    {
        $manager = User::factory()->manager()->create();
        $leave = Leave::factory()->approved()->create();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/leaves/{$leave->id}/review", ['status' => 'rejected'])
            ->assertStatus(422);
    }

    public function test_employee_cannot_review_leaves(): void
    {
        $employee = User::factory()->employee()->create();
        $leave = Leave::factory()->create();

        $this->actingAs($employee, 'sanctum')
            ->patchJson("/api/leaves/{$leave->id}/review", ['status' => 'approved'])
            ->assertStatus(403);
    }
}
