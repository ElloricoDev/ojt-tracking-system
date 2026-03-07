<?php

namespace App\Services;

use App\Models\DtrRecord;
use App\Models\DtrLog;
use App\Models\OjtAssignment;
use App\Models\Student;
use App\Models\Supervisor;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Illuminate\Support\Facades\Cache;

class DashboardAnalyticsService
{
    public function __construct(
        private readonly StudentRepositoryInterface $studentRepository,
        private readonly ReportService $reportService,
    ) {
    }

    public function adminPayload(): array
    {
        return Cache::remember('dashboard:admin:v1', now()->addMinutes(2), function (): array {
            $attendanceTrends = DtrLog::query()
                ->selectRaw('date, SUM(total_hours) as rendered_hours, COUNT(*) as total_logs')
                ->groupBy('date')
                ->orderBy('date', 'desc')
                ->limit(14)
                ->get()
                ->reverse()
                ->values();

            $lateTrends = DtrLog::query()
                ->selectRaw('date, SUM(CASE WHEN is_late = 1 THEN 1 ELSE 0 END) as late_count')
                ->groupBy('date')
                ->orderBy('date', 'desc')
                ->limit(14)
                ->get()
                ->reverse()
                ->values();

            return [
                'stats' => [
                    'total_students' => Student::query()->count(),
                    'total_supervisors' => Supervisor::query()->count(),
                    'active_internships' => OjtAssignment::query()->where('status', 'active')->count(),
                    'attendance_logs' => DtrLog::query()->count(),
                    'late_attendance' => DtrLog::query()->where('is_late', true)->count(),
                ],
                'charts' => [
                    'attendance_trends' => $attendanceTrends,
                    'late_statistics' => $lateTrends,
                    'hours_distribution' => [
                        'rendered_hours' => round((float) DtrLog::query()->sum('total_hours'), 2),
                        'required_hours' => round((float) Student::query()->sum('required_hours'), 2),
                    ],
                ],
            ];
        });
    }

    public function supervisorPayload(Supervisor $supervisor): array
    {
        $attendanceStats = DtrLog::query()
            ->selectRaw("SUM(CASE WHEN status IN ('pending','late','missing_timeout','flagged') THEN 1 ELSE 0 END) as pending_approvals")
            ->selectRaw('SUM(CASE WHEN is_late = 1 THEN 1 ELSE 0 END) as late_attendance')
            ->whereHas('student.activeAssignment', fn ($query) => $query->where('supervisor_id', $supervisor->id))
            ->first();

        $reports = $this->reportService->supervisorReports($supervisor->id, 10);

        return [
            'stats' => [
                'assigned_interns' => OjtAssignment::query()->where('supervisor_id', $supervisor->id)->where('status', 'active')->count(),
                'pending_approvals' => (int) ($attendanceStats?->pending_approvals ?? 0),
                'late_attendance' => (int) ($attendanceStats?->late_attendance ?? 0),
            ],
            'interns' => $this->studentRepository->assignedToSupervisor($supervisor->id),
            'recent_reports' => $reports->items(),
        ];
    }

    public function studentPayload(Student $student): array
    {
        $legacySummary = DtrLog::query()
            ->where('student_id', $student->id)
            ->selectRaw('COUNT(*) as total_logs')
            ->selectRaw('SUM(total_hours) as total_hours')
            ->selectRaw('SUM(CASE WHEN is_late = 1 THEN 1 ELSE 0 END) as total_late')
            ->first();

        $recordSummary = DtrRecord::query()
            ->where('intern_id', $student->id)
            ->where('status', '!=', 'rejected')
            ->selectRaw('COUNT(*) as total_logs')
            ->selectRaw('SUM(total_hours) as total_hours')
            ->selectRaw("SUM(CASE WHEN LOWER(COALESCE(remarks, '')) LIKE '%late%' THEN 1 ELSE 0 END) as total_late")
            ->first();

        $totalLogs = (int) ($legacySummary?->total_logs ?? 0) + (int) ($recordSummary?->total_logs ?? 0);
        $totalRenderedHours = round((float) ($legacySummary?->total_hours ?? 0) + (float) ($recordSummary?->total_hours ?? 0), 2);
        $lateCount = (int) ($legacySummary?->total_late ?? 0) + (int) ($recordSummary?->total_late ?? 0);
        $completedHours = max((float) $student->completed_hours, $totalRenderedHours);

        $legacyRecent = DtrLog::query()
            ->where('student_id', $student->id)
            ->latest('date')
            ->take(7)
            ->get()
            ->map(function (DtrLog $log): array {
                $localTimeIn = $log->time_in?->copy()->setTimezone(config('app.timezone'));
                $localTimeOut = $log->time_out?->copy()->setTimezone(config('app.timezone'));

                return [
                    'date' => $log->date?->toDateString(),
                    'time_in' => $localTimeIn?->format('H:i:s'),
                    'time_out' => $localTimeOut?->format('H:i:s'),
                    'total_hours' => (float) $log->total_hours,
                    'status' => (string) $log->status,
                    'source' => 'dtr_log',
                    '_sort' => sprintf(
                        '%s %s',
                        $log->date?->toDateString() ?? '0000-00-00',
                        $localTimeOut?->format('H:i:s') ?? $localTimeIn?->format('H:i:s') ?? '00:00:00'
                    ),
                ];
            });

        $recordRecent = DtrRecord::query()
            ->where('intern_id', $student->id)
            ->where('status', '!=', 'rejected')
            ->latest('date')
            ->take(7)
            ->get()
            ->map(function (DtrRecord $record): array {
                $timeIn = $record->am_in ?: $record->pm_in;
                $timeOut = $record->pm_out ?: $record->am_out;

                return [
                    'date' => $record->date?->toDateString(),
                    'time_in' => $timeIn,
                    'time_out' => $timeOut,
                    'total_hours' => (float) $record->total_hours,
                    'status' => (string) $record->status,
                    'source' => 'dtr_record',
                    '_sort' => sprintf(
                        '%s %s',
                        $record->date?->toDateString() ?? '0000-00-00',
                        $timeOut ?? $timeIn ?? '00:00:00'
                    ),
                ];
            });

        $recentLogs = $legacyRecent
            ->concat($recordRecent)
            ->sortByDesc('_sort')
            ->take(7)
            ->values()
            ->map(function (array $row): array {
                unset($row['_sort']);

                return $row;
            });

        return [
            'student' => [
                'name' => $student->user->name,
                'school' => $student->school,
                'course' => $student->course,
                'required_hours' => (float) $student->required_hours,
                'completed_hours' => $completedHours,
                'remaining_hours' => max(0, round((float) $student->required_hours - $completedHours, 2)),
                'internship_status' => $student->internship_status,
            ],
            'attendance' => [
                'total_logs' => $totalLogs,
                'total_rendered_hours' => $totalRenderedHours,
                'late_count' => $lateCount,
            ],
            'recent_logs' => $recentLogs,
        ];
    }
}
