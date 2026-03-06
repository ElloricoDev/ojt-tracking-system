<?php

namespace App\Repositories\Eloquent;

use App\Models\DailyReport;
use App\Repositories\Contracts\DailyReportRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DailyReportRepository implements DailyReportRepositoryInterface
{
    public function create(array $data): DailyReport
    {
        return DailyReport::query()->create($data);
    }

    public function update(DailyReport $report, array $data): DailyReport
    {
        $report->fill($data);
        $report->save();

        return $report->refresh();
    }

    public function byStudent(int $studentId, int $perPage = 15): LengthAwarePaginator
    {
        return DailyReport::query()
            ->where('student_id', $studentId)
            ->latest('report_date')
            ->paginate($perPage);
    }

    public function forSupervisor(int $supervisorId, int $perPage = 15): LengthAwarePaginator
    {
        return DailyReport::query()
            ->with('student.user')
            ->whereHas('student.activeAssignment', fn ($query) => $query->where('supervisor_id', $supervisorId))
            ->latest('report_date')
            ->paginate($perPage);
    }
}
