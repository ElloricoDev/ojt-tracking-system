<?php

namespace Tests\Feature\Dtr;

use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_time_in_and_time_out(): void
    {
        $studentRole = Role::query()->create(['name' => 'student']);

        $user = User::factory()->create([
            'role_id' => $studentRole->id,
            'password' => 'password123',
            'email_verified_at' => now(),
        ]);

        $student = Student::factory()->create([
            'user_id' => $user->id,
            'required_hours' => 200,
            'completed_hours' => 0,
            'internship_status' => 'active',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/dtr/time-in', [
            'location_lat' => 14.5995,
            'location_lng' => 120.9842,
            'remarks' => 'Started shift',
        ])->assertCreated();

        $timeoutResponse = $this->postJson('/api/dtr/time-out', [
            'remarks' => 'Completed shift',
        ]);

        $timeoutResponse->assertOk();
        $this->assertContains($timeoutResponse->json('data.status'), ['pending', 'late']);

        $this->assertDatabaseHas('dtr_logs', [
            'student_id' => $student->id,
        ]);
    }
}
