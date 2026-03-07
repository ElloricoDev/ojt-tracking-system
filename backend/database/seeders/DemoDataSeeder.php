<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\InternSchedule;
use App\Models\OjtAssignment;
use App\Models\Role;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $supervisorRole = Role::query()->where('name', 'supervisor')->firstOrFail();
        $studentRole = Role::query()->where('name', 'student')->firstOrFail();

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@ojt.local'],
            [
                'name' => 'System Admin',
                'password' => 'password123',
                'role_id' => $adminRole->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        $company = Company::query()->updateOrCreate(
            ['company_name' => 'Acme Technologies'],
            [
                'address' => '123 Enterprise Ave, Metro Manila',
                'industry' => 'Information Technology',
                'contact_person' => 'Jane Manager',
                'contact_email' => 'jane.manager@acme.local',
            ]
        );

        $supervisorUser = User::query()->updateOrCreate(
            ['email' => 'supervisor@ojt.local'],
            [
                'name' => 'Supervisor One',
                'password' => 'password123',
                'role_id' => $supervisorRole->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        $supervisor = Supervisor::query()->updateOrCreate(
            ['user_id' => $supervisorUser->id],
            [
                'company_id' => $company->id,
                'position' => 'HR Supervisor',
            ]
        );

        $studentUser = User::query()->updateOrCreate(
            ['email' => 'student@ojt.local'],
            [
                'name' => 'Student Intern',
                'password' => 'password123',
                'role_id' => $studentRole->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        $student = Student::query()->updateOrCreate(
            ['user_id' => $studentUser->id],
            [
                'school' => 'Sample University',
                'course' => 'BS Information Technology',
                'required_hours' => 500,
                'completed_hours' => 0,
                'internship_status' => 'active',
            ]
        );

        OjtAssignment::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'supervisor_id' => $supervisor->id,
                'company_id' => $company->id,
            ],
            [
                'start_date' => now()->startOfMonth(),
                'end_date' => now()->addMonths(4),
                'status' => 'active',
            ]
        );

        InternSchedule::query()->updateOrCreate(
            ['intern_id' => null],
            [
                'start_am' => '08:00:00',
                'end_am' => '12:00:00',
                'start_pm' => '13:00:00',
                'end_pm' => '17:00:00',
            ]
        );

        InternSchedule::query()->updateOrCreate(
            ['intern_id' => $student->id],
            [
                'start_am' => '08:00:00',
                'end_am' => '12:00:00',
                'start_pm' => '13:00:00',
                'end_pm' => '17:00:00',
            ]
        );

        SystemSetting::query()->updateOrCreate(
            ['key' => 'attendance.late_cutoff'],
            ['value' => '08:15:00', 'type' => 'string']
        );

        SystemSetting::query()->updateOrCreate(
            ['key' => 'attendance.geofence_radius'],
            ['value' => '5000', 'type' => 'integer']
        );

        $admin->tokens()->delete();
        $supervisorUser->tokens()->delete();
        $studentUser->tokens()->delete();
    }
}
