<?php

namespace Tests\Feature\Supervisor;

use App\Models\Company;
use App\Models\DtrLog;
use App\Models\OjtAssignment;
use App\Models\Role;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SupervisorApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_supervisor_can_approve_and_reject_dtr(): void
    {
        $studentRole = Role::query()->create(['name' => 'student']);
        $supervisorRole = Role::query()->create(['name' => 'supervisor']);

        $company = Company::factory()->create();

        $supervisorUser = User::factory()->create([
            'role_id' => $supervisorRole->id,
            'email_verified_at' => now(),
        ]);

        $supervisor = Supervisor::factory()->create([
            'user_id' => $supervisorUser->id,
            'company_id' => $company->id,
        ]);

        $studentUser = User::factory()->create([
            'role_id' => $studentRole->id,
            'email_verified_at' => now(),
        ]);

        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'internship_status' => 'active',
        ]);

        OjtAssignment::factory()->create([
            'student_id' => $student->id,
            'supervisor_id' => $supervisor->id,
            'company_id' => $company->id,
            'status' => 'active',
        ]);

        $dtrLog = DtrLog::factory()->create([
            'student_id' => $student->id,
            'status' => 'pending',
            'date' => now()->toDateString(),
        ]);

        Sanctum::actingAs($supervisorUser);

        $this->postJson('/api/dtr/approve', [
            'dtr_log_id' => $dtrLog->id,
        ])->assertOk()->assertJsonPath('data.status', 'approved');

        $secondLog = DtrLog::factory()->create([
            'student_id' => $student->id,
            'status' => 'pending',
            'date' => now()->subDay()->toDateString(),
        ]);

        $this->postJson('/api/dtr/reject', [
            'dtr_log_id' => $secondLog->id,
            'remarks' => 'Incomplete attendance details',
        ])->assertOk()->assertJsonPath('data.status', 'rejected');
    }
}
