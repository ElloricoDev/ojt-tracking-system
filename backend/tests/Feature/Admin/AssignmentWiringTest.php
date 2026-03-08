<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\OjtAssignment;
use App\Models\Role;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssignmentWiringTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignment_store_uses_supervisor_company_link(): void
    {
        $this->actingAsAdmin();
        $student = Student::factory()->create();

        $supervisorCompany = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $supervisor = Supervisor::factory()->create([
            'company_id' => $supervisorCompany->id,
        ]);

        $this->postJson('/api/admin/assignments', [
            'student_id' => $student->id,
            'supervisor_id' => $supervisor->id,
            'company_id' => $otherCompany->id,
            'start_date' => '2026-03-08',
            'status' => 'active',
        ])
            ->assertCreated()
            ->assertJsonPath('data.company_id', $supervisorCompany->id);

        $this->assertDatabaseHas('ojt_assignments', [
            'student_id' => $student->id,
            'supervisor_id' => $supervisor->id,
            'company_id' => $supervisorCompany->id,
            'status' => 'active',
        ]);
    }

    public function test_assignment_update_rewires_company_to_selected_supervisor(): void
    {
        $this->actingAsAdmin();
        $student = Student::factory()->create();

        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $supervisorA = Supervisor::factory()->create(['company_id' => $companyA->id]);
        $supervisorB = Supervisor::factory()->create(['company_id' => $companyB->id]);

        $assignment = OjtAssignment::factory()->create([
            'student_id' => $student->id,
            'supervisor_id' => $supervisorA->id,
            'company_id' => $companyA->id,
            'status' => 'active',
        ]);

        $this->putJson("/api/admin/assignments/{$assignment->id}", [
            'supervisor_id' => $supervisorB->id,
            'company_id' => $companyA->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.company_id', $companyB->id);

        $this->assertDatabaseHas('ojt_assignments', [
            'id' => $assignment->id,
            'supervisor_id' => $supervisorB->id,
            'company_id' => $companyB->id,
        ]);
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
