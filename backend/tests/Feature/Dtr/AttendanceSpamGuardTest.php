<?php

namespace Tests\Feature\Dtr;

use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceSpamGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_attendance_is_guarded_by_two_session_sequence(): void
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

        Sanctum::actingAs($user);

        // Cannot time out without an active time-in.
        $this->postJson('/api/attendance/time-out')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attendance']);

        // AM session
        $this->travelTo(Carbon::create(2026, 3, 7, 8, 0, 0, config('app.timezone')));
        $this->postJson('/api/attendance/time-in')
            ->assertCreated();

        // Prevent duplicate IN spam.
        $this->postJson('/api/attendance/time-in')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attendance']);

        $this->travelTo(Carbon::create(2026, 3, 7, 12, 0, 0, config('app.timezone')));
        $this->postJson('/api/attendance/time-out')
            ->assertOk();

        // Prevent duplicate OUT spam.
        $this->postJson('/api/attendance/time-out')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attendance']);

        // PM session
        $this->travelTo(Carbon::create(2026, 3, 7, 13, 0, 0, config('app.timezone')));
        $this->postJson('/api/attendance/time-in')
            ->assertCreated();

        $this->travelTo(Carbon::create(2026, 3, 7, 17, 0, 0, config('app.timezone')));
        $this->postJson('/api/attendance/time-out')
            ->assertOk();

        // Block any extra actions after full day is complete.
        $this->postJson('/api/attendance/time-in')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attendance']);

        $this->postJson('/api/attendance/time-out')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attendance']);

        $this->assertDatabaseCount('attendance_logs', 4);
        $this->assertDatabaseHas('attendance_logs', [
            'intern_id' => $student->id,
            'log_type' => 'time_in',
        ]);
        $this->assertDatabaseHas('attendance_logs', [
            'intern_id' => $student->id,
            'log_type' => 'time_out',
        ]);
    }

    public function test_pm_only_day_is_marked_complete_after_single_pm_pair(): void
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

        Sanctum::actingAs($user);

        $this->travelTo(Carbon::create(2026, 3, 8, 14, 5, 0, config('app.timezone')));
        $this->postJson('/api/attendance/time-in')
            ->assertCreated()
            ->assertJsonPath('message', 'PM time-in recorded.')
            ->assertJsonPath('data.pm_in', '14:05:00');

        $this->travelTo(Carbon::create(2026, 3, 8, 17, 5, 0, config('app.timezone')));
        $this->postJson('/api/attendance/time-out')
            ->assertOk()
            ->assertJsonPath('message', 'PM time-out recorded.')
            ->assertJsonPath('data.pm_out', '17:05:00')
            ->assertJsonPath('data.status', 'generated');

        $this->postJson('/api/attendance/time-in')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attendance']);

        $this->postJson('/api/attendance/time-out')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attendance']);

        $this->assertDatabaseCount('attendance_logs', 2);
        $this->assertDatabaseHas('dtr_records', [
            'intern_id' => $student->id,
            'date' => '2026-03-08',
            'am_in' => null,
            'am_out' => null,
            'pm_in' => '14:05:00',
            'pm_out' => '17:05:00',
            'status' => 'generated',
        ]);
    }

    public function test_pm_only_logs_are_visible_in_monthly_dtr_rows(): void
    {
        $studentRole = Role::query()->create(['name' => 'student']);

        $user = User::factory()->create([
            'role_id' => $studentRole->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        Student::factory()->create([
            'user_id' => $user->id,
            'required_hours' => 200,
            'completed_hours' => 0,
            'internship_status' => 'active',
        ]);

        Sanctum::actingAs($user);

        $pmIn = Carbon::create(2026, 3, 7, 15, 45, 0, config('app.timezone'));
        $pmOut = $pmIn->copy()->addMinute();

        $this->travelTo($pmIn);

        $this->postJson('/api/attendance/time-in')
            ->assertCreated()
            ->assertJsonPath('data.pm_in', '15:45:00');

        $this->travelTo($pmOut);

        $this->postJson('/api/attendance/time-out')
            ->assertOk()
            ->assertJsonPath('data.pm_out', '15:46:00');

        $monthly = $this->getJson('/api/dtr/monthly?month=2026-03')
            ->assertOk()
            ->json('rows');

        $target = collect($monthly)->firstWhere('day', 7);

        $this->assertNotNull($target);
        $this->assertNull($target['am_in']);
        $this->assertNull($target['am_out']);
        $this->assertSame('15:45:00', $target['pm_in']);
        $this->assertSame('15:46:00', $target['pm_out']);
        $this->assertDatabaseCount('dtr_records', 1);
    }

    public function test_second_in_and_out_are_mapped_to_pm_even_before_one_pm(): void
    {
        $studentRole = Role::query()->create(['name' => 'student']);

        $user = User::factory()->create([
            'role_id' => $studentRole->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        Student::factory()->create([
            'user_id' => $user->id,
            'required_hours' => 200,
            'completed_hours' => 0,
            'internship_status' => 'active',
        ]);

        Sanctum::actingAs($user);

        // AM pair
        $this->travelTo(Carbon::create(2026, 3, 7, 11, 58, 55, config('app.timezone')));
        $this->postJson('/api/attendance/time-in')->assertCreated();

        $this->travelTo(Carbon::create(2026, 3, 7, 11, 59, 0, config('app.timezone')));
        $this->postJson('/api/attendance/time-out')->assertOk();

        // PM pair entered before 1PM (edge case reported by user)
        $this->travelTo(Carbon::create(2026, 3, 7, 12, 0, 48, config('app.timezone')));
        $this->postJson('/api/attendance/time-in')->assertCreated();

        $this->travelTo(Carbon::create(2026, 3, 7, 12, 0, 51, config('app.timezone')));
        $this->postJson('/api/attendance/time-out')->assertOk();

        $monthly = $this->getJson('/api/dtr/monthly?month=2026-03')
            ->assertOk()
            ->json('rows');

        $target = collect($monthly)->firstWhere('day', 7);

        $this->assertNotNull($target);
        $this->assertSame('11:58:55', $target['am_in']);
        $this->assertSame('11:59:00', $target['am_out']);
        $this->assertSame('12:00:48', $target['pm_in']);
        $this->assertSame('12:00:51', $target['pm_out']);
    }
}
