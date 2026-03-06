<?php

namespace App\Repositories\Contracts;

use App\Models\DailyReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DailyReportRepositoryInterface
{
    public function create(array $data): DailyReport;

    public function update(DailyReport $report, array $data): DailyReport;

    public function byStudent(int $studentId, int $perPage = 15): LengthAwarePaginator;

    public function forSupervisor(int $supervisorId, int $perPage = 15): LengthAwarePaginator;
}
