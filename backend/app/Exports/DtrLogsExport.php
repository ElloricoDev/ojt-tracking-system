<?php

namespace App\Exports;

use App\Models\DtrLog;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DtrLogsExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(private readonly ?int $studentId = null)
    {
    }

    public function collection(): Collection
    {
        return DtrLog::query()
            ->with('student.user')
            ->when($this->studentId, fn ($query) => $query->where('student_id', $this->studentId))
            ->latest('date')
            ->get()
            ->map(fn (DtrLog $log) => [
                'student' => $log->student?->user?->name,
                'date' => $log->date?->toDateString(),
                'time_in' => $log->time_in?->toDateTimeString(),
                'time_out' => $log->time_out?->toDateTimeString(),
                'hours' => $log->total_hours,
                'status' => $log->status,
                'remarks' => $log->remarks,
            ]);
    }

    public function headings(): array
    {
        return ['Student', 'Date', 'Time In', 'Time Out', 'Hours', 'Status', 'Remarks'];
    }
}
