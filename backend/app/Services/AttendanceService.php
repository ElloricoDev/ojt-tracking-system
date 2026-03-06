<?php

namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\DtrLog;
use App\Models\Student;
use App\Models\Supervisor;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(
        private readonly AttendanceRepositoryInterface $attendanceRepository,
        private readonly StudentRepositoryInterface $studentRepository,
        private readonly DTRCalculationService $calculationService,
        private readonly NotificationService $notificationService,
        private readonly DatabaseManager $db,
    ) {
    }

    public function timeIn(Student $student, array $payload): DtrLog
    {
        $now = Carbon::now();

        $existing = $this->attendanceRepository->findTodayByStudent($student->id, $now);

        if ($existing !== null) {
            throw ValidationException::withMessages([
                'date' => ['You are already timed in for today.'],
            ]);
        }

        return $this->db->transaction(function () use ($student, $payload, $now) {
            $isLate = $this->calculationService->isLate($now);

            $dtrLog = $this->attendanceRepository->create([
                'student_id' => $student->id,
                'date' => $now->toDateString(),
                'time_in' => $now,
                'location_lat' => $payload['location_lat'] ?? null,
                'location_lng' => $payload['location_lng'] ?? null,
                'remarks' => $payload['remarks'] ?? null,
                'status' => $isLate ? 'late' : 'pending',
                'is_late' => $isLate,
            ]);

            AttendanceSession::query()->create([
                'student_id' => $student->id,
                'dtr_log_id' => $dtrLog->id,
                'date' => $now->toDateString(),
                'session_token' => (string) str()->uuid(),
                'geofence_valid' => $this->isWithinGeofence(
                    $payload['location_lat'] ?? null,
                    $payload['location_lng'] ?? null,
                ),
                'anomaly_detected' => false,
                'metadata' => [
                    'time_in_ip' => request()->ip(),
                    'qr_payload' => $payload['qr_code'] ?? null,
                ],
            ]);

            $this->notificationService->notifyUser(
                $student->user_id,
                'attendance',
                'Time-in recorded',
                'Your time-in has been recorded successfully.',
                ['dtr_log_id' => $dtrLog->id],
            );

            return $dtrLog;
        });
    }

    public function timeOut(Student $student, array $payload): DtrLog
    {
        $now = Carbon::now();
        $dtrLog = $this->attendanceRepository->findTodayByStudent($student->id, $now);

        if (! $dtrLog) {
            throw ValidationException::withMessages([
                'date' => ['No time-in record found for today.'],
            ]);
        }

        if ($dtrLog->time_out) {
            throw ValidationException::withMessages([
                'time_out' => ['You already timed out for today.'],
            ]);
        }

        return $this->db->transaction(function () use ($dtrLog, $student, $payload, $now) {
            $hours = $this->calculationService->calculateRenderedHours($dtrLog->time_in, $now);

            $updated = $this->attendanceRepository->update($dtrLog, [
                'time_out' => $now,
                'total_hours' => $hours,
                'remarks' => $payload['remarks'] ?? $dtrLog->remarks,
                'status' => $dtrLog->is_late ? 'late' : 'pending',
            ]);

            $completedHours = (float) $student->dtrLogs()
                ->whereIn('status', ['approved', 'pending', 'late'])
                ->sum('total_hours');

            $this->studentRepository->updateCompletedHours($student, $completedHours);

            $this->notificationService->notifyUser(
                $student->user_id,
                'attendance',
                'Time-out recorded',
                'Your time-out has been recorded and hours were computed.',
                ['dtr_log_id' => $updated->id, 'hours' => $hours],
            );

            return $updated;
        });
    }

    public function history(Student $student, int $perPage = 15): LengthAwarePaginator
    {
        return $this->attendanceRepository->historyForStudent($student->id, $perPage);
    }

    public function approve(Supervisor $supervisor, int $dtrLogId): DtrLog
    {
        return $this->reviewDtrLog(
            supervisor: $supervisor,
            dtrLogId: $dtrLogId,
            status: 'approved',
            notificationType: 'approval',
            notificationTitle: 'DTR approved',
            notificationMessage: 'Your DTR log has been approved by your supervisor.',
            rejectionRemarks: null,
        );
    }

    public function reject(Supervisor $supervisor, int $dtrLogId, string $remarks): DtrLog
    {
        return $this->reviewDtrLog(
            supervisor: $supervisor,
            dtrLogId: $dtrLogId,
            status: 'rejected',
            notificationType: 'rejection',
            notificationTitle: 'DTR rejected',
            notificationMessage: 'Your DTR log was rejected. Check remarks for details.',
            rejectionRemarks: $remarks,
        );
    }

    public function pendingForSupervisor(Supervisor $supervisor, int $perPage = 15): LengthAwarePaginator
    {
        return $this->attendanceRepository->pendingBySupervisor($supervisor->id, $perPage);
    }

    private function reviewDtrLog(
        Supervisor $supervisor,
        int $dtrLogId,
        string $status,
        string $notificationType,
        string $notificationTitle,
        string $notificationMessage,
        ?string $rejectionRemarks,
    ): DtrLog {
        $dtrLog = $this->attendanceRepository->findById($dtrLogId);

        if (! $dtrLog) {
            throw ValidationException::withMessages([
                'dtr_log_id' => ['DTR log does not exist.'],
            ]);
        }

        $this->ensureSupervisorOwnsStudent($supervisor->id, $dtrLog->student_id);

        return $this->db->transaction(function () use ($dtrLog, $supervisor, $status, $notificationType, $notificationTitle, $notificationMessage, $rejectionRemarks) {
            $updated = $this->attendanceRepository->update($dtrLog, [
                'status' => $status,
                'approved_by' => $supervisor->id,
                'approved_at' => now(),
                'rejection_remarks' => $rejectionRemarks,
            ]);

            $this->notificationService->notifyUser(
                $updated->student->user_id,
                $notificationType,
                $notificationTitle,
                $notificationMessage,
                ['dtr_log_id' => $updated->id, 'remarks' => $rejectionRemarks],
            );

            return $updated;
        });
    }

    private function ensureSupervisorOwnsStudent(int $supervisorId, int $studentId): void
    {
        $ownsStudent = \App\Models\OjtAssignment::query()
            ->where('supervisor_id', $supervisorId)
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->exists();

        if (! $ownsStudent) {
            throw ValidationException::withMessages([
                'authorization' => ['This intern is not assigned to the current supervisor.'],
            ]);
        }
    }

    private function isWithinGeofence(?float $lat, ?float $lng): bool
    {
        if ($lat === null || $lng === null) {
            return true;
        }

        $centerLat = (float) config('ojt.geofence.center_lat', 0);
        $centerLng = (float) config('ojt.geofence.center_lng', 0);
        $radiusMeters = (float) config('ojt.geofence.radius_meters', 5000);

        if ($centerLat === 0.0 && $centerLng === 0.0) {
            return true;
        }

        $distance = $this->haversine($lat, $lng, $centerLat, $centerLng);

        return $distance <= $radiusMeters;
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) ** 2;

        return 2 * $earthRadius * asin(min(1, sqrt($a)));
    }
}
