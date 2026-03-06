<?php

namespace App\Exports;

use App\Models\DtrLog;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AttendanceSummaryExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function collection(): Collection
    {
        return DtrLog::query()
            ->selectRaw('date, COUNT(*) as total_logs, SUM(CASE WHEN is_late = 1 THEN 1 ELSE 0 END) as late_count, SUM(total_hours) as total_hours')
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->date,
                'total_logs' => (int) $row->total_logs,
                'late_count' => (int) $row->late_count,
                'total_hours' => round((float) $row->total_hours, 2),
            ]);
    }

    public function headings(): array
    {
        return ['Date', 'Total Logs', 'Late Count', 'Total Hours'];
    }
}
