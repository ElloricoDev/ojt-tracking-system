<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exports\AttendanceSummaryExport;
use App\Exports\DtrLogsExport;
use App\Exports\StudentProgressExport;
use App\Http\Controllers\Controller;
use App\Models\DtrLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportExportController extends Controller
{
    public function dtrExcel(Request $request)
    {
        $studentId = $request->integer('student_id');

        return Excel::download(new DtrLogsExport($studentId), 'dtr-report.xlsx');
    }

    public function attendanceExcel()
    {
        return Excel::download(new AttendanceSummaryExport(), 'attendance-report.xlsx');
    }

    public function progressExcel()
    {
        return Excel::download(new StudentProgressExport(), 'student-progress-report.xlsx');
    }

    public function dtrPdf(Request $request)
    {
        $studentId = $request->integer('student_id');

        $logs = DtrLog::query()
            ->with('student.user')
            ->when($studentId, fn ($query) => $query->where('student_id', $studentId))
            ->latest('date')
            ->get();

        $pdf = Pdf::loadView('exports.dtr', ['logs' => $logs]);

        return $pdf->download('dtr-report.pdf');
    }
}
