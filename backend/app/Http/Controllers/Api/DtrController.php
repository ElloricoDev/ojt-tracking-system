<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\RespondsWithPagination;
use App\Http\Requests\Dtr\TimeInRequest;
use App\Http\Requests\Dtr\TimeOutRequest;
use App\Http\Resources\DtrLogResource;
use App\Services\AttendanceService;
use App\Services\Context\UserContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DtrController extends Controller
{
    use RespondsWithPagination;

    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly UserContextService $userContext,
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
}
