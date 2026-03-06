<?php

namespace App\Repositories\Eloquent;

use App\Models\Student;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Illuminate\Support\Collection;

class StudentRepository implements StudentRepositoryInterface
{
    public function findByUserId(int $userId): ?Student
    {
        return Student::query()
            ->with(['user.role', 'activeAssignment.company', 'activeAssignment.supervisor.user'])
            ->where('user_id', $userId)
            ->first();
    }

    public function findById(int $studentId): ?Student
    {
        return Student::query()->find($studentId);
    }

    public function updateCompletedHours(Student $student, float $hours): Student
    {
        $student->completed_hours = $hours;

        if ($student->completed_hours >= $student->required_hours && $student->required_hours > 0) {
            $student->internship_status = 'completed';
        } elseif ($student->completed_hours > 0 && $student->internship_status === 'pending') {
            $student->internship_status = 'active';
        }

        $student->save();

        return $student->refresh();
    }

    public function assignedToSupervisor(int $supervisorId): Collection
    {
        return Student::query()
            ->with(['user', 'activeAssignment.company'])
            ->whereHas('activeAssignment', fn ($query) => $query->where('supervisor_id', $supervisorId))
            ->get();
    }
}
