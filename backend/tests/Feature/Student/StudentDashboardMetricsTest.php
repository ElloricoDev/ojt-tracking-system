<?php

namespace Tests\Feature\Student;

use App\Models\DtrRecord;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentDashboardMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_metrics_use_generated_dtr_records(): void
    {
        $studentRole = Role::query()->create(['name' => 'student']);

        $user = User::factory()->create([
            'role_id' => $studentRole->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $student = Student::factory()->create([
            'user_id' => $user->id,
            'required_hours' => 200,
            'completed_hours' => 0,
            'internship_status' => 'active',
        ]);

        DtrRecord::query()->create([
            'intern_id' => $student->id,
            'date' => '2026-03-05',
            'am_in' => null,
            'am_out' => null,
            'pm_in' => '13:00:00',
            'pm_out' => '17:00:00',
            'total_hours' => 4,
            'overtime_hours' => 0,
            'remarks' => 'Late arrival (30 min)',
            'status' => 'generated',
            'created_at' => now(),
        ]);

        DtrRecord::query()->create([
            'intern_id' => $student->id,
            'date' => '2026-03-06',
            'am_in' => '08:00:00',
            'am_out' => '12:00:00',
            'pm_in' => '13:00:00',
            'pm_out' => '17:00:00',
            'total_hours' => 8,
            'overtime_hours' => 0,
            'remarks' => null,
            'status' => 'generated',
            'created_at' => now(),
        ]);

        DtrRecord::query()->create([
            'intern_id' => $student->id,
            'date' => '2026-03-07',
            'am_in' => '08:00:00',
            'am_out' => '12:00:00',
            'pm_in' => '13:00:00',
            'pm_out' => '17:00:00',
            'total_hours' => 8,
            'overtime_hours' => 0,
            'remarks' => 'Late arrival (10 min)',
            'status' => 'rejected',
            'created_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/student/dashboard')
            ->assertOk()
            ->assertJsonPath('attendance.total_logs', 2)
            ->assertJsonPath('attendance.total_rendered_hours', 12)
            ->assertJsonPath('attendance.late_count', 1)
            ->assertJsonPath('student.completed_hours', 12)
            ->assertJsonPath('student.remaining_hours', 188);

        $recentLogs = $response->json('recent_logs');

        $this->assertCount(2, $recentLogs);
        $this->assertSame('2026-03-06', $recentLogs[0]['date']);
        $this->assertSame('08:00:00', $recentLogs[0]['time_in']);
        $this->assertSame('17:00:00', $recentLogs[0]['time_out']);
    }
}
