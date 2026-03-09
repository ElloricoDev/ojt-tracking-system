<?php

namespace Tests\Feature\Admin;

use App\Models\DtrLog;
use App\Models\DtrRecord;
use App\Models\OjtAssignment;
use App\Models\Role;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminDashboardMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_aggregates_legacy_and_generated_attendance_data(): void
    {
        $this->actingAsAdmin();

        $student = Student::factory()->create([
            'required_hours' => 200,
        ]);

        $supervisor = Supervisor::factory()->create();

        OjtAssignment::factory()->create([
            'student_id' => $student->id,
            'supervisor_id' => $supervisor->id,
            'company_id' => $supervisor->company_id,
            'status' => 'active',
        ]);

        DtrLog::factory()->create([
            'student_id' => $student->id,
            'date' => '2026-03-05',
            'total_hours' => 8,
            'is_late' => true,
        ]);

        DtrRecord::query()->create([
            'intern_id' => $student->id,
            'date' => '2026-03-05',
            'am_in' => '13:00:00',
            'am_out' => null,
            'pm_in' => null,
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

        Cache::flush();

        $response = $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.total_students', 1)
            ->assertJsonPath('stats.total_supervisors', 1)
            ->assertJsonPath('stats.active_internships', 1)
            ->assertJsonPath('stats.attendance_logs', 3)
            ->assertJsonPath('stats.late_attendance', 2)
            ->assertJsonPath('stats.total_rendered_hours', 20)
            ->assertJsonPath('charts.hours_distribution.rendered_hours', 20)
            ->assertJsonPath('charts.hours_distribution.required_hours', 200);

        $attendanceTrends = collect($response->json('charts.attendance_trends'))->keyBy('date');
        $lateStatistics = collect($response->json('charts.late_statistics'))->keyBy('date');

        $this->assertSame(12.0, (float) $attendanceTrends['2026-03-05']['rendered_hours']);
        $this->assertSame(8.0, (float) $attendanceTrends['2026-03-06']['rendered_hours']);
        $this->assertSame(2, (int) $lateStatistics['2026-03-05']['late_count']);
        $this->assertSame(0, (int) $lateStatistics['2026-03-06']['late_count']);
        $this->assertArrayNotHasKey('2026-03-07', $attendanceTrends->all());
        $this->assertArrayNotHasKey('2026-03-07', $lateStatistics->all());
    }

    private function actingAsAdmin(): User
    {
        $adminRole = Role::query()->firstOrCreate(['name' => 'admin']);

        $user = User::factory()->create([
            'role_id' => $adminRole->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        return $user;
    }
}
