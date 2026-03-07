<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\RespondsWithPagination;
use App\Models\AttendanceLog;
use App\Models\DtrRecord;
use App\Http\Requests\Dtr\TimeInRequest;
use App\Http\Requests\Dtr\TimeOutRequest;
use App\Http\Resources\DtrLogResource;
use App\Services\AttendanceService;
use App\Services\Context\UserContextService;
use App\Services\DTRGeneratorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DtrController extends Controller
{
    use RespondsWithPagination;

    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly UserContextService $userContext,
        private readonly DTRGeneratorService $generatorService,
    ) {
    }

    public function timeIn(TimeInRequest $request): JsonResponse
    {
        $student = $this->userContext->studentByUserId($request->user()->id);

        $dtrLog = $this->attendanceService->timeIn($student, $request->validated());

        return response()->json([
            'message' => 'Time-in recorded.',
            'data' => new DtrLogResource($dtrLog->load('student.user')),
        ], 201);
    }

    public function timeOut(TimeOutRequest $request): JsonResponse
    {
        $student = $this->userContext->studentByUserId($request->user()->id);

        $dtrLog = $this->attendanceService->timeOut($student, $request->validated());

        return response()->json([
            'message' => 'Time-out recorded.',
            'data' => new DtrLogResource($dtrLog->load('student.user')),
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $student = $this->userContext->studentByUserId($request->user()->id);

        $history = $this->attendanceService->history($student, (int) $request->integer('per_page', 15));

        return $this->paginatedResponse($history, DtrLogResource::class);
    }

    public function myRecords(Request $request): JsonResponse
    {
        $student = $this->userContext->studentByUserId($request->user()->id);
        $perPage = (int) $request->integer('per_page', 31);

        $records = DtrRecord::query()
            ->where('intern_id', $student->id)
            ->orderByDesc('date')
            ->paginate($perPage);

        return response()->json($records);
    }

    public function monthly(Request $request): JsonResponse
    {
        $student = $this->userContext->studentByUserId($request->user()->id);
        $month = $request->string('month', now()->format('Y-m'))->toString();
        $target = strlen($month) === 7 ? Carbon::parse($month.'-01') : Carbon::parse($month);
        $this->syncMonthRecordsFromLogs($student, $target);

        $summary = $this->generatorService->buildMonthlySummary($student, $target);

        return response()->json([
            'month' => $target->format('Y-m'),
            'records' => $summary['records'],
            'rows' => $summary['rows'],
            'summary' => $summary['summary'],
        ]);
    }

    public function monthlyPdf(Request $request)
    {
        $student = $this->userContext->studentByUserId($request->user()->id);
        $month = $request->string('month', now()->format('Y-m'))->toString();
        $target = strlen($month) === 7 ? Carbon::parse($month.'-01') : Carbon::parse($month);
        $this->syncMonthRecordsFromLogs($student, $target);

        $summary = $this->generatorService->buildMonthlySummary($student, $target);

        $pdf = Pdf::loadView('exports.csc-form-48', [
            'student' => $student->load(['user', 'activeAssignment.company']),
            'month' => $target,
            'rows' => $summary['rows'],
            'summary' => $summary['summary'],
        ]);

        return $pdf->download(sprintf('CSC-Form-48-%s-%s.pdf', $student->id, $target->format('Y-m')));
    }

    public function addPastProgress(Request $request): JsonResponse
    {
        $student = $this->userContext->studentByUserId($request->user()->id);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'am_in' => ['nullable', 'date_format:H:i'],
            'am_out' => ['nullable', 'date_format:H:i'],
            'pm_in' => ['nullable', 'date_format:H:i'],
            'pm_out' => ['nullable', 'date_format:H:i'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $localDate = Carbon::createFromFormat('Y-m-d', (string) $validated['date'], config('app.timezone'))->startOfDay();
        $todayStart = now(config('app.timezone'))->startOfDay();

        if ($localDate->greaterThanOrEqualTo($todayStart)) {
            throw ValidationException::withMessages([
                'date' => ['Past progress can only be added for dates before today.'],
            ]);
        }

        $hasAmPair = ! empty($validated['am_in']) && ! empty($validated['am_out']);
        $hasPmPair = ! empty($validated['pm_in']) && ! empty($validated['pm_out']);

        if (! $hasAmPair && ! $hasPmPair) {
            throw ValidationException::withMessages([
                'time' => ['At least one complete AM or PM time pair is required.'],
            ]);
        }

        if (($validated['am_in'] ?? null) xor ($validated['am_out'] ?? null)) {
            throw ValidationException::withMessages([
                'am' => ['AM in/out must both be provided.'],
            ]);
        }

        if (($validated['pm_in'] ?? null) xor ($validated['pm_out'] ?? null)) {
            throw ValidationException::withMessages([
                'pm' => ['PM in/out must both be provided.'],
            ]);
        }

        $existing = AttendanceLog::query()
            ->where('intern_id', $student->id)
            ->whereDate('log_time', $localDate->toDateString())
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'date' => ['This date already has attendance logs.'],
            ]);
        }

        $amIn = $validated['am_in'] ?? null;
        $amOut = $validated['am_out'] ?? null;
        $pmIn = $validated['pm_in'] ?? null;
        $pmOut = $validated['pm_out'] ?? null;

        if ($amIn !== null && $amOut !== null && $amOut <= $amIn) {
            throw ValidationException::withMessages([
                'am_out' => ['AM out time must be later than AM in time.'],
            ]);
        }

        if ($pmIn !== null && $pmOut !== null && $pmOut <= $pmIn) {
            throw ValidationException::withMessages([
                'pm_out' => ['PM out time must be later than PM in time.'],
            ]);
        }

        $record = DB::transaction(function () use ($student, $localDate, $validated, $amIn, $amOut, $pmIn, $pmOut) {
            $toLocalDateTime = fn (string $time): Carbon => Carbon::createFromFormat(
                'Y-m-d H:i',
                $localDate->toDateString().' '.$time,
                config('app.timezone'),
            );

            $entries = collect([
                $amIn ? ['type' => 'time_in', 'time' => $toLocalDateTime($amIn)] : null,
                $amOut ? ['type' => 'time_out', 'time' => $toLocalDateTime($amOut)] : null,
                $pmIn ? ['type' => 'time_in', 'time' => $toLocalDateTime($pmIn)] : null,
                $pmOut ? ['type' => 'time_out', 'time' => $toLocalDateTime($pmOut)] : null,
            ])
                ->filter()
                ->sortBy(fn (array $item) => $item['time']->timestamp)
                ->values();

            foreach ($entries as $entry) {
                AttendanceLog::query()->create([
                    'intern_id' => $student->id,
                    'log_time' => $entry['time'],
                    'log_type' => $entry['type'],
                    'created_at' => now(),
                ]);
            }

            $record = $this->generatorService->generateForDate($student, $localDate);

            if (! empty($validated['remarks'])) {
                $prefix = 'Manual entry: '.trim((string) $validated['remarks']);
                $record->remarks = $record->remarks ? $record->remarks.'; '.$prefix : $prefix;
                $record->save();
            }

            return $record->fresh();
        });

        return response()->json([
            'message' => 'Past progress has been added and DTR was generated.',
            'data' => $record,
        ], 201);
    }

    private function syncMonthRecordsFromLogs(\App\Models\Student $student, Carbon $target): void
    {
        [$monthStart, $monthEnd] = [
            $target->copy()->startOfMonth()->startOfDay(),
            $target->copy()->endOfMonth()->endOfDay(),
        ];

        $logs = AttendanceLog::query()
            ->where('intern_id', $student->id)
            ->whereBetween('log_time', [$monthStart, $monthEnd])
            ->orderBy('log_time')
            ->get();

        $dates = $logs
            ->map(fn (AttendanceLog $log) => $log->log_time?->copy()->toDateString())
            ->filter()
            ->unique()
            ->values();

        foreach ($dates as $date) {
            $this->generatorService->generateForDate($student, (string) $date);
        }
    }
}
