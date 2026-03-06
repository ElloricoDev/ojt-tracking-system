<?php

namespace App\Services\Admin;

use App\Models\Role;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserProvisioningService
{
    public function __construct(private readonly UserRepositoryInterface $userRepository)
    {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload): User
    {
        $role = Role::query()->findOrFail((int) $payload['role_id']);
        $studentProfile = $payload['student_profile'] ?? null;
        $supervisorProfile = $payload['supervisor_profile'] ?? null;

        $this->validateRoleProfilePayload($role->name, $studentProfile, $supervisorProfile);

        /** @var array<string, mixed> $userData */
        $userData = Arr::except($payload, ['student_profile', 'supervisor_profile']);

        return DB::transaction(function () use ($role, $userData, $studentProfile, $supervisorProfile): User {
            $user = $this->userRepository->create($userData);

            if ($role->name === 'student') {
                Student::query()->create([
                    'user_id' => $user->id,
                    'school' => $studentProfile['school'],
                    'course' => $studentProfile['course'],
                    'required_hours' => (float) $studentProfile['required_hours'],
                    'completed_hours' => (float) ($studentProfile['completed_hours'] ?? 0),
                    'internship_status' => $studentProfile['internship_status'] ?? 'pending',
                ]);
            }

            if ($role->name === 'supervisor') {
                Supervisor::query()->create([
                    'user_id' => $user->id,
                    'company_id' => $supervisorProfile['company_id'],
                    'position' => $supervisorProfile['position'] ?? null,
                ]);
            }

            return $user->refresh();
        });
    }

    private function validateRoleProfilePayload(string $roleName, mixed $studentProfile, mixed $supervisorProfile): void
    {
        $errors = [];

        if ($roleName === 'student' && ! is_array($studentProfile)) {
            $errors['student_profile'] = ['Student profile data is required when role is student.'];
        }

        if ($roleName === 'supervisor' && ! is_array($supervisorProfile)) {
            $errors['supervisor_profile'] = ['Supervisor profile data is required when role is supervisor.'];
        }

        if ($roleName !== 'student' && is_array($studentProfile)) {
            $errors['student_profile'] = ['Student profile is only allowed for student role.'];
        }

        if ($roleName !== 'supervisor' && is_array($supervisorProfile)) {
            $errors['supervisor_profile'] = ['Supervisor profile is only allowed for supervisor role.'];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
