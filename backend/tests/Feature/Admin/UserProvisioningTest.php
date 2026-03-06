<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\Role;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_student_user_with_profile(): void
    {
        $adminRole = Role::query()->create(['name' => 'admin']);
        $studentRole = Role::query()->create(['name' => 'student']);

        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/admin/users', [
            'name' => 'Student One',
            'email' => 'student.one@test.local',
            'phone' => '09170000001',
            'role_id' => $studentRole->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => true,
            'send_verification_email' => false,
            'mark_email_verified' => true,
            'student_profile' => [
                'school' => 'State University',
                'course' => 'BSIT',
                'required_hours' => 500,
                'completed_hours' => 0,
                'internship_status' => 'pending',
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.role.name', 'student')
            ->assertJsonPath('data.student.school', 'State University');

        $this->assertDatabaseHas('users', [
            'email' => 'student.one@test.local',
            'role_id' => $studentRole->id,
        ]);

        $this->assertDatabaseHas('students', [
            'school' => 'State University',
            'course' => 'BSIT',
        ]);
    }

    public function test_admin_can_create_supervisor_user_with_profile(): void
    {
        $adminRole = Role::query()->create(['name' => 'admin']);
        $supervisorRole = Role::query()->create(['name' => 'supervisor']);
        $company = Company::factory()->create();

        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/admin/users', [
            'name' => 'Supervisor One',
            'email' => 'supervisor.one@test.local',
            'role_id' => $supervisorRole->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'send_verification_email' => false,
            'mark_email_verified' => true,
            'supervisor_profile' => [
                'company_id' => $company->id,
                'position' => 'HR Manager',
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.role.name', 'supervisor')
            ->assertJsonPath('data.supervisor.company_id', $company->id);

        $this->assertDatabaseHas('users', [
            'email' => 'supervisor.one@test.local',
            'role_id' => $supervisorRole->id,
        ]);

        $this->assertDatabaseHas('supervisors', [
            'company_id' => $company->id,
            'position' => 'HR Manager',
        ]);
    }

    public function test_student_role_requires_student_profile_payload(): void
    {
        $adminRole = Role::query()->create(['name' => 'admin']);
        $studentRole = Role::query()->create(['name' => 'student']);

        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/admin/users', [
            'name' => 'Incomplete Student',
            'email' => 'incomplete.student@test.local',
            'role_id' => $studentRole->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'send_verification_email' => false,
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['student_profile']);
    }

    public function test_admin_can_update_student_profile_via_user_update_endpoint(): void
    {
        $adminRole = Role::query()->create(['name' => 'admin']);
        $studentRole = Role::query()->create(['name' => 'student']);

        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'email_verified_at' => now(),
        ]);

        $studentUser = User::factory()->create([
            'role_id' => $studentRole->id,
            'email_verified_at' => now(),
        ]);

        Student::factory()->create([
            'user_id' => $studentUser->id,
            'school' => 'Old School',
            'course' => 'Old Course',
            'required_hours' => 300,
            'completed_hours' => 50,
            'internship_status' => 'active',
        ]);

        Sanctum::actingAs($admin);

        $response = $this->putJson("/api/admin/users/{$studentUser->id}", [
            'name' => 'Updated Student',
            'email' => 'updated.student@test.local',
            'role_id' => $studentRole->id,
            'is_active' => true,
            'student_profile' => [
                'school' => 'New School',
                'course' => 'BSCS',
                'required_hours' => 500,
                'completed_hours' => 125,
                'internship_status' => 'active',
            ],
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Student')
            ->assertJsonPath('data.student.school', 'New School');

        $this->assertDatabaseHas('users', [
            'id' => $studentUser->id,
            'email' => 'updated.student@test.local',
        ]);

        $this->assertDatabaseHas('students', [
            'user_id' => $studentUser->id,
            'school' => 'New School',
            'course' => 'BSCS',
        ]);
    }

    public function test_admin_can_update_supervisor_profile_via_user_update_endpoint(): void
    {
        $adminRole = Role::query()->create(['name' => 'admin']);
        $supervisorRole = Role::query()->create(['name' => 'supervisor']);
        $oldCompany = Company::factory()->create();
        $newCompany = Company::factory()->create();

        $admin = User::factory()->create([
            'role_id' => $adminRole->id,
            'email_verified_at' => now(),
        ]);

        $supervisorUser = User::factory()->create([
            'role_id' => $supervisorRole->id,
            'email_verified_at' => now(),
        ]);

        Supervisor::factory()->create([
            'user_id' => $supervisorUser->id,
            'company_id' => $oldCompany->id,
            'position' => 'Old Position',
        ]);

        Sanctum::actingAs($admin);

        $response = $this->putJson("/api/admin/users/{$supervisorUser->id}", [
            'name' => 'Updated Supervisor',
            'role_id' => $supervisorRole->id,
            'is_active' => true,
            'supervisor_profile' => [
                'company_id' => $newCompany->id,
                'position' => 'New Position',
            ],
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Supervisor')
            ->assertJsonPath('data.supervisor.company_id', $newCompany->id);

        $this->assertDatabaseHas('supervisors', [
            'user_id' => $supervisorUser->id,
            'company_id' => $newCompany->id,
            'position' => 'New Position',
        ]);
    }
}
