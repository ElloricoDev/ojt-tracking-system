<?php

namespace App\Services;

use App\Models\DailyReport;
use App\Models\Student;
use App\Repositories\Contracts\DailyReportRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;

class ReportService
{
    public function __construct(
        private readonly DailyReportRepositoryInterface $reportRepository,
        private readonly NotificationService $notificationService,
    ) {
    }

    public function createReport(Student $student, array $payload): DailyReport
    {
        $attachments = collect($payload['attachments'] ?? [])
            ->map(function (UploadedFile $file): string {
                return $file->store('daily-reports', 'public');
            })
            ->values()
            ->all();

        $report = $this->reportRepository->create([
            'student_id' => $student->id,
            'report_date' => $payload['report_date'],
            'description' => $payload['description'],
            'tasks_completed' => $payload['tasks_completed'],
            'attachments' => $attachments,
        ]);

        if ($student->activeAssignment?->supervisor?->user_id) {
            $this->notificationService->notifyUser(
                $student->activeAssignment->supervisor->user_id,
                'daily-report',
                'New daily report submitted',
                sprintf('%s submitted a daily report.', $student->user->name),
                ['daily_report_id' => $report->id],
            );
        }

        return $report;
    }

    public function studentReports(Student $student, int $perPage = 15): LengthAwarePaginator
    {
        return $this->reportRepository->byStudent($student->id, $perPage);
    }

    public function supervisorReports(int $supervisorId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->reportRepository->forSupervisor($supervisorId, $perPage);
    }
}
