<?php

namespace App\Repositories\Eloquent;

use App\Models\DtrLog;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class AttendanceRepository implements AttendanceRepositoryInterface
{
    public function findTodayByStudent(int $studentId, Carbon $date): ?DtrLog
    {
        return DtrLog::query()
            ->where('student_id', $studentId)
            ->whereDate('date', $date->toDateString())
            ->first();
    }

    public function create(array $data): DtrLog
    {
        return DtrLog::query()->create($data);
    }

    public function update(DtrLog $dtrLog, array $data): DtrLog
    {
        $dtrLog->fill($data);
        $dtrLog->save();

        return $dtrLog->refresh();
    }

    public function findById(int $id): ?DtrLog
    {
        return DtrLog::query()->find($id);
    }

    public function historyForStudent(int $studentId, int $perPage = 15): LengthAwarePaginator
    {
        return DtrLog::query()
            ->with('approver.user')
            ->where('student_id', $studentId)
            ->latest('date')
            ->paginate($perPage);
    }

    public function pendingBySupervisor(int $supervisorId, int $perPage = 15): LengthAwarePaginator
    {
        return DtrLog::query()
            ->with(['student.user', 'student.activeAssignment.supervisor'])
            ->whereIn('status', ['pending', 'late', 'missing_timeout', 'flagged'])
            ->whereHas('student.activeAssignment', fn ($query) => $query->where('supervisor_id', $supervisorId))
            ->latest('date')
            ->paginate($perPage);
    }
}
