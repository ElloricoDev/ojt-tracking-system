<?php

namespace App\Exports;

use App\Models\Student;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentProgressExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function collection(): Collection
    {
        return Student::query()
            ->with('user')
            ->get()
            ->map(fn (Student $student) => [
                'student' => $student->user?->name,
                'school' => $student->school,
                'course' => $student->course,
                'required_hours' => round((float) $student->required_hours, 2),
                'completed_hours' => round((float) $student->completed_hours, 2),
                'remaining_hours' => max(0, round((float) $student->required_hours - (float) $student->completed_hours, 2)),
                'status' => $student->internship_status,
            ]);
    }

    public function headings(): array
    {
        return ['Student', 'School', 'Course', 'Required Hours', 'Completed Hours', 'Remaining Hours', 'Status'];
    }
}
