<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\DtrRecord;
use App\Models\InternSchedule;
use App\Models\Student;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DTRGeneratorService
{
    public function generateForDate(Student $intern, CarbonInterface|string $date): DtrRecord
    {
        $targetDate = Carbon::parse($date)->startOfDay();
        $dateKey = $targetDate->toDateString();
        $schedule = $this->resolveSchedule($intern, $targetDate);

        $logs = AttendanceLog::query()
            ->where('intern_id', $intern->id)
            ->whereDate('log_time', $targetDate->toDateString())
            ->orderBy('log_time')
            ->get();

        [$amInRaw, $amOutRaw, $pmInRaw, $pmOutRaw, $insCount, $outsCount] = $this->mapLogsToSessions($logs, $schedule);

        $amIn = $this->normalizeClockIn($amInRaw, $schedule['start_am']);
        $pmIn = $this->normalizeClockIn($pmInRaw, $schedule['start_pm']);

        $amMinutes = $this->computeSessionMinutes($amInRaw, $amOutRaw, $schedule['start_am'], $schedule['end_am']);
        $pmMinutes = $this->computeSessionMinutes($pmInRaw, $pmOutRaw, $schedule['start_pm'], $schedule['end_pm']);

        $totalHours = round(($amMinutes + $pmMinutes) / 60, 2);
        $overtimeHours = round($this->computeOvertimeMinutes($pmOutRaw, $schedule['end_pm']) / 60, 2);

        $existing = DB::table('dtr_records')
            ->where('intern_id', $intern->id)
            ->whereRaw('date(date) = ?', [$dateKey])
            ->first();

        $payload = [
            'am_in' => $amIn?->format('H:i:s'),
            'am_out' => $amOutRaw?->format('H:i:s'),
            'pm_in' => $pmIn?->format('H:i:s'),
            'pm_out' => $pmOutRaw?->format('H:i:s'),
            'total_hours' => $totalHours,
            'overtime_hours' => $overtimeHours,
            'remarks' => $this->buildRemarks(
                amInRaw: $amInRaw,
                amOutRaw: $amOutRaw,
                pmInRaw: $pmInRaw,
                pmOutRaw: $pmOutRaw,
                startAm: $schedule['start_am'],
                endPm: $schedule['end_pm'],
                insCount: $insCount,
                outsCount: $outsCount,
            ),
            'status' => $this->resolveStatus($amInRaw, $amOutRaw, $pmInRaw, $pmOutRaw, $existing?->status),
        ];

        if ($existing) {
            DB::table('dtr_records')
                ->where('id', $existing->id)
                ->update($payload);
        } else {
            DB::table('dtr_records')->insert([
                'intern_id' => $intern->id,
                'date' => $dateKey,
                'created_at' => now(),
                ...$payload,
            ]);
        }

        $this->syncStudentProgress($intern);

        return DtrRecord::query()
            ->where('intern_id', $intern->id)
            ->whereRaw('date(date) = ?', [$dateKey])
            ->firstOrFail();
    }

    public function buildMonthlySummary(Student $intern, CarbonInterface|string $month): array
    {
        $target = Carbon::parse($month)->startOfMonth();
        $start = $target->copy()->startOfMonth();
        $end = $target->copy()->endOfMonth();
        $schedule = $this->resolveSchedule($intern, $target);
        $requiredDailyMinutes = $this->requiredDailyMinutes($schedule);

        $records = DtrRecord::query()
            ->where('intern_id', $intern->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date')
            ->get();

        $rows = [];

        for ($day = 1; $day <= $target->daysInMonth; $day++) {
            $date = $target->copy()->day($day)->toDateString();
            $record = $records->first(fn (DtrRecord $row) => $row->date?->toDateString() === $date);

            $totalMinutes = (int) round(((float) ($record?->total_hours ?? 0)) * 60);
            $hasAttendance = $record !== null
                && ($record->am_in !== null || $record->am_out !== null || $record->pm_in !== null || $record->pm_out !== null);
            $undertimeMinutes = $hasAttendance ? max(0, $requiredDailyMinutes - $totalMinutes) : 0;

            $rows[] = [
                'day' => $day,
                'date' => $date,
                'am_in' => $record?->am_in,
                'am_out' => $record?->am_out,
                'pm_in' => $record?->pm_in,
                'pm_out' => $record?->pm_out,
                'undertime_hours' => $hasAttendance ? intdiv($undertimeMinutes, 60) : null,
                'undertime_minutes' => $hasAttendance ? ($undertimeMinutes % 60) : null,
                'total_hours' => (float) ($record?->total_hours ?? 0),
                'overtime_hours' => (float) ($record?->overtime_hours ?? 0),
                'remarks' => $record?->remarks,
                'status' => $record?->status ?? 'missing',
            ];
        }

        return [
            'records' => $records,
            'rows' => $rows,
            'summary' => [
                'total_hours' => (float) $records->sum('total_hours'),
                'overtime_hours' => (float) $records->sum('overtime_hours'),
                'late_days' => $records->filter(
                    fn (DtrRecord $row) => str_contains(strtolower((string) $row->remarks), 'late')
                )->count(),
                'missing_timeout_days' => $records->filter(
                    fn (DtrRecord $row) => str_contains(strtolower((string) $row->remarks), 'missing')
                )->count(),
            ],
        ];
    }

    /**
     * @return array{0:?Carbon,1:?Carbon,2:?Carbon,3:?Carbon,4:int,5:int}
     */
    private function mapLogsToSessions(Collection $logs, array $schedule): array
    {
        $ins = $logs->where('log_type', 'time_in')->values();
        $outs = $logs->where('log_type', 'time_out')->values();

        // CSC flow mapping:
        // first IN/OUT -> AM, second IN/OUT -> PM.
        $firstIn = $ins->first() ? $this->localLogTime($ins->first()) : null;
        $firstOut = $outs->first() ? $this->localLogTime($outs->first()) : null;
        $secondIn = $ins->get(1) ? $this->localLogTime($ins->get(1)) : null;
        $secondOut = $outs->get(1) ? $this->localLogTime($outs->get(1)) : null;

        $amIn = $firstIn;
        $amOut = $firstOut;
        $pmIn = $secondIn;
        $pmOut = $secondOut;

        // PM-only fallback when the first session starts after the AM cutoff.
        $pmBoundary = $schedule['end_am'];
        if (! $secondIn && ! $secondOut && $firstIn && $firstIn->greaterThanOrEqualTo($pmBoundary)) {
            $amIn = null;
            $amOut = null;
            $pmIn = $firstIn;
            $pmOut = ($firstOut && $firstOut->greaterThanOrEqualTo($pmBoundary)) ? $firstOut : null;
        }

        return [$amIn, $amOut, $pmIn, $pmOut, $ins->count(), $outs->count()];
    }

    private function resolveSchedule(Student $intern, CarbonInterface $date): array
    {
        $default = InternSchedule::query()->whereNull('intern_id')->first();
        $schedule = $intern->internSchedule ?? $default;

        $startAm = $schedule?->start_am ?? '08:00:00';
        $endAm = $schedule?->end_am ?? '12:00:00';
        $startPm = $schedule?->start_pm ?? '13:00:00';
        $endPm = $schedule?->end_pm ?? '17:00:00';

        return [
            'start_am' => Carbon::parse($date->toDateString().' '.$startAm),
            'end_am' => Carbon::parse($date->toDateString().' '.$endAm),
            'start_pm' => Carbon::parse($date->toDateString().' '.$startPm),
            'end_pm' => Carbon::parse($date->toDateString().' '.$endPm),
        ];
    }

    private function normalizeClockIn(?Carbon $value, Carbon $sessionStart): ?Carbon
    {
        if (! $value) {
            return null;
        }

        return $value;
    }

    private function computeSessionMinutes(?Carbon $inRaw, ?Carbon $outRaw, Carbon $sessionStart, Carbon $sessionEnd): int
    {
        if (! $inRaw || ! $outRaw || $outRaw->lessThanOrEqualTo($inRaw)) {
            return 0;
        }

        $effectiveIn = $inRaw->lessThan($sessionStart) ? $sessionStart->copy() : $inRaw->copy();
        $effectiveOut = $outRaw->greaterThan($sessionEnd) ? $sessionEnd->copy() : $outRaw->copy();

        if ($effectiveOut->lessThanOrEqualTo($effectiveIn)) {
            return 0;
        }

        $seconds = $effectiveIn->diffInSeconds($effectiveOut, false);

        if ($seconds <= 0) {
            return 0;
        }

        return (int) ceil($seconds / 60);
    }

    private function computeOvertimeMinutes(?Carbon $pmOutRaw, Carbon $endPm): int
    {
        if (! $pmOutRaw || $pmOutRaw->lessThanOrEqualTo($endPm)) {
            return 0;
        }

        return $endPm->diffInMinutes($pmOutRaw);
    }

    private function resolveStatus(?Carbon $amInRaw, ?Carbon $amOutRaw, ?Carbon $pmInRaw, ?Carbon $pmOutRaw, ?string $existingStatus): string
    {
        if (in_array($existingStatus, ['approved', 'rejected'], true)) {
            return $existingStatus;
        }

        $hasFullDay = $amInRaw && $amOutRaw && $pmInRaw && $pmOutRaw;
        $hasPmOnlyDay = ! $amInRaw && ! $amOutRaw && $pmInRaw && $pmOutRaw;

        if (! $hasFullDay && ! $hasPmOnlyDay) {
            return 'incomplete';
        }

        return 'generated';
    }

    private function buildRemarks(
        ?Carbon $amInRaw,
        ?Carbon $amOutRaw,
        ?Carbon $pmInRaw,
        ?Carbon $pmOutRaw,
        Carbon $startAm,
        Carbon $endPm,
        int $insCount,
        int $outsCount
    ): ?string {
        $remarks = [];

        if ($amInRaw && $amInRaw->greaterThan($startAm)) {
            $remarks[] = sprintf('Late arrival (%d min)', $startAm->diffInMinutes($amInRaw));
        }

        if ($amInRaw && ! $amOutRaw) {
            $remarks[] = 'Missing AM time-out';
        }

        if ($pmInRaw && ! $pmOutRaw) {
            $remarks[] = 'Missing PM time-out';
        }

        if ($pmOutRaw && $pmOutRaw->lessThan($endPm)) {
            $remarks[] = sprintf('Early departure (%d min)', $pmOutRaw->diffInMinutes($endPm));
        }

        if ($insCount > 2 || $outsCount > 2) {
            $ignored = max(0, $insCount - 2) + max(0, $outsCount - 2);
            $remarks[] = sprintf('Multiple logs detected (%d ignored)', $ignored);
        }

        return $remarks === [] ? null : implode('; ', $remarks);
    }

    private function localLogTime(AttendanceLog $log): Carbon
    {
        return $log->log_time
            ? $log->log_time->copy()->setTimezone(config('app.timezone'))
            : now(config('app.timezone'));
    }

    private function requiredDailyMinutes(array $schedule): int
    {
        $amMinutes = $schedule['start_am']->diffInMinutes($schedule['end_am']);
        $pmMinutes = $schedule['start_pm']->diffInMinutes($schedule['end_pm']);

        return max(0, $amMinutes + $pmMinutes);
    }

    private function syncStudentProgress(Student $intern): void
    {
        $completedHours = round((float) DB::table('dtr_records')
            ->where('intern_id', $intern->id)
            ->where('status', '!=', 'rejected')
            ->sum('total_hours'), 2);

        $internshipStatus = $intern->internship_status;

        if ((float) $intern->required_hours > 0 && $completedHours >= (float) $intern->required_hours) {
            $internshipStatus = 'completed';
        } elseif ($completedHours > 0 && $internshipStatus === 'pending') {
            $internshipStatus = 'active';
        }

        DB::table('students')
            ->where('id', $intern->id)
            ->update([
                'completed_hours' => $completedHours,
                'internship_status' => $internshipStatus,
            ]);

        $intern->completed_hours = $completedHours;
        $intern->internship_status = $internshipStatus;
    }
}
