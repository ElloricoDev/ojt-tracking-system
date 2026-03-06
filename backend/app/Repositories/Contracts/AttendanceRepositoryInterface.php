<?php

namespace App\Repositories\Contracts;

use App\Models\DtrLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

interface AttendanceRepositoryInterface
{
    public function findTodayByStudent(int $studentId, Carbon $date): ?DtrLog;

    public function create(array $data): DtrLog;

    public function update(DtrLog $dtrLog, array $data): DtrLog;

    public function findById(int $id): ?DtrLog;

    public function historyForStudent(int $studentId, int $perPage = 15): LengthAwarePaginator;

    public function pendingBySupervisor(int $supervisorId, int $perPage = 15): LengthAwarePaginator;
}
