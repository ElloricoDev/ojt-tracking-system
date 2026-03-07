<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\InternSchedule;
use App\Models\Student;
use Carbon\Carbon;
use App\Services\Context\UserContextService;
use App\Services\DTRGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly UserContextService $userContext,
        private readonly DTRGeneratorService $generator,
    ) {
    }

    public function timeIn(): JsonResponse
    {
        $intern = $this->userContext->studentByUserId(auth()->id());
        $localNow = now(config('app.timezone'));
        $phaseLabel = null;

        $record = DB::transaction(function () use ($intern, $localNow, &$phaseLabel) {
            // Serialize attendance writes per intern to prevent rapid duplicate inserts.
            Student::query()->whereKey($intern->id)->lockForUpdate()->first();
            $todayLogs = $this->todayLogs($intern->id, $localNow);
            $expected = $this->expectedNextAction($intern, $todayLogs);

            if ($expected === null) {
                throw ValidationException::withMessages([
                    'attendance' => ['Daily attendance is already complete.'],
                ]);
            }

            if ($expected === 'invalid') {
                throw ValidationException::withMessages([
                    'attendance' => ['Attendance sequence is invalid for today. Please contact the coordinator.'],
                ]);
            }

            if ($expected !== 'time_in') {
                throw ValidationException::withMessages([
                    'attendance' => ['You must time out first before timing in again.'],
                ]);
            }

            $phaseLabel = $this->timeInPhaseLabel($intern, $todayLogs, $localNow);

            AttendanceLog::query()->create([
                'intern_id' => $intern->id,
                'log_time' => $localNow,
                'log_type' => 'time_in',
                'created_at' => now(),
            ]);

            return $this->generator->generateForDate($intern, $localNow);
        });

        return response()->json([
            'message' => ($phaseLabel ?? 'AM').' time-in recorded.',
            'data' => $record,
        ], 201);
    }

    public function timeOut(): JsonResponse
    {
        $intern = $this->userContext->studentByUserId(auth()->id());
        $localNow = now(config('app.timezone'));
        $phaseLabel = null;

        $record = DB::transaction(function () use ($intern, $localNow, &$phaseLabel) {
            // Serialize attendance writes per intern to prevent rapid duplicate inserts.
            Student::query()->whereKey($intern->id)->lockForUpdate()->first();
            $todayLogs = $this->todayLogs($intern->id, $localNow);
            $expected = $this->expectedNextAction($intern, $todayLogs);

            if ($expected === null) {
                throw ValidationException::withMessages([
                    'attendance' => ['Daily attendance is already complete.'],
                ]);
            }

            if ($expected === 'invalid') {
                throw ValidationException::withMessages([
                    'attendance' => ['Attendance sequence is invalid for today. Please contact the coordinator.'],
                ]);
            }

            if ($expected !== 'time_out') {
                throw ValidationException::withMessages([
                    'attendance' => ['No active time-in found for today.'],
                ]);
            }

            $phaseLabel = $this->timeOutPhaseLabel($intern, $todayLogs);

            AttendanceLog::query()->create([
                'intern_id' => $intern->id,
                'log_time' => $localNow,
                'log_type' => 'time_out',
                'created_at' => now(),
            ]);

            return $this->generator->generateForDate($intern, $localNow);
        });

        return response()->json([
            'message' => ($phaseLabel ?? 'AM').' time-out recorded.',
            'data' => $record,
        ]);
    }

    private function todayLogs(int $internId, Carbon $localNow): Collection
    {
        return AttendanceLog::query()
            ->where('intern_id', $internId)
            ->whereDate('log_time', $localNow->toDateString())
            ->orderBy('log_time')
            ->lockForUpdate()
            ->get();
    }

    private function expectedNextAction(Student $intern, Collection $todayLogs): ?string
    {
        $inCount = $todayLogs->where('log_type', 'time_in')->count();
        $outCount = $todayLogs->where('log_type', 'time_out')->count();

        if ($inCount === 0 && $outCount === 0) {
            return 'time_in';
        }

        if ($inCount === 1 && $outCount === 0) {
            return 'time_out';
        }

        if ($inCount === 1 && $outCount === 1) {
            if ($this->isFirstSessionAfternoon($intern, $todayLogs)) {
                return null;
            }

            return 'time_in';
        }

        if ($inCount === 2 && $outCount === 1) {
            return 'time_out';
        }

        if ($inCount === 2 && $outCount === 2) {
            return null;
        }

        return 'invalid';
    }

    private function timeInPhaseLabel(Student $intern, Collection $todayLogs, Carbon $localNow): string
    {
        $inCount = $todayLogs->where('log_type', 'time_in')->count();
        $outCount = $todayLogs->where('log_type', 'time_out')->count();

        if ($inCount === 0 && $outCount === 0) {
            return $localNow->greaterThanOrEqualTo($this->resolveAmCutoff($intern, $localNow)) ? 'PM' : 'AM';
        }

        return ($inCount === 1 && $outCount === 1) ? 'PM' : 'AM';
    }

    private function timeOutPhaseLabel(Student $intern, Collection $todayLogs): string
    {
        $inCount = $todayLogs->where('log_type', 'time_in')->count();
        $outCount = $todayLogs->where('log_type', 'time_out')->count();

        if ($inCount === 1 && $outCount === 0 && $this->isFirstSessionAfternoon($intern, $todayLogs)) {
            return 'PM';
        }

        return ($inCount === 2 && $outCount === 1) ? 'PM' : 'AM';
    }

    private function isFirstSessionAfternoon(Student $intern, Collection $todayLogs): bool
    {
        $firstIn = $todayLogs->firstWhere('log_type', 'time_in');

        if (! $firstIn instanceof AttendanceLog || ! $firstIn->log_time) {
            return false;
        }

        $localFirstIn = $firstIn->log_time->copy()->setTimezone(config('app.timezone'));
        $amCutoff = $this->resolveAmCutoff($intern, $localFirstIn);

        return $localFirstIn->greaterThanOrEqualTo($amCutoff);
    }

    private function resolveAmCutoff(Student $intern, Carbon $reference): Carbon
    {
        $default = InternSchedule::query()->whereNull('intern_id')->first();
        $schedule = $intern->internSchedule ?? $default;
        $endAm = $schedule?->end_am ?? '12:00:00';

        return Carbon::parse($reference->toDateString().' '.$endAm, config('app.timezone'));
    }
}
