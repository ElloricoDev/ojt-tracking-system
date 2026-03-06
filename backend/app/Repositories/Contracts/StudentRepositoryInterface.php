<?php

namespace App\Repositories\Contracts;

use App\Models\Student;
use Illuminate\Support\Collection;

interface StudentRepositoryInterface
{
    public function findByUserId(int $userId): ?Student;

    public function findById(int $studentId): ?Student;

    public function updateCompletedHours(Student $student, float $hours): Student;

    public function assignedToSupervisor(int $supervisorId): Collection;
}
