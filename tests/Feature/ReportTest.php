<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_all_reports(): void
    {
        $admin = User::factory()->admin()->create();

        $endpoints = [
            '/api/reports/overview',
            '/api/reports/departments',
            '/api/reports/salaries',
            '/api/reports/attendance',
            '/api/reports/leaves',
        ];

        foreach ($endpoints as $endpoint) {
            $this->actingAs($admin, 'sanctum')
                ->getJson($endpoint)
                ->assertOk();
        }
    }

    public function test_employee_cannot_access_reports(): void
    {
        $employee = User::factory()->employee()->create();

        $this->actingAs($employee, 'sanctum')
            ->getJson('/api/reports/overview')
            ->assertStatus(403);
    }
}
