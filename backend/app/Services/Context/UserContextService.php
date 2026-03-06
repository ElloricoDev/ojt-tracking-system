<?php

namespace App\Services\Context;

use App\Models\Student;
use App\Models\Supervisor;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class UserContextService
{
    public function __construct(private readonly StudentRepositoryInterface $studentRepository)
    {
    }

    public function studentByUserId(int $userId): Student
    {
        $student = $this->studentRepository->findByUserId($userId);

        if (! $student) {
            throw new UnprocessableEntityHttpException('Student profile is not configured. Ask admin to create your intern profile first.');
        }

        return $student;
    }

    public function supervisorByUserId(int $userId): Supervisor
    {
        $supervisor = Supervisor::query()
            ->with(['company', 'user.role'])
            ->where('user_id', $userId)
            ->first();

        if (! $supervisor) {
            throw new UnprocessableEntityHttpException('Supervisor profile is not configured. Ask admin to set up your supervisor profile first.');
        }

        return $supervisor;
    }
}
