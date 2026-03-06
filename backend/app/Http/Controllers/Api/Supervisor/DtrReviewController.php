<?php

namespace App\Http\Controllers\Api\Supervisor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\RespondsWithPagination;
use App\Http\Requests\Dtr\ApproveDtrRequest;
use App\Http\Requests\Dtr\RejectDtrRequest;
use App\Http\Resources\DtrLogResource;
use App\Services\AttendanceService;
use App\Services\Context\UserContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DtrReviewController extends Controller
{
    use RespondsWithPagination;

    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly UserContextService $userContext,
    )
    {
    }

    public function pending(Request $request): JsonResponse
    {
        $supervisor = $this->userContext->supervisorByUserId($request->user()->id);

        $pending = $this->attendanceService->pendingForSupervisor($supervisor, (int) $request->integer('per_page', 15));

        return $this->paginatedResponse($pending, DtrLogResource::class);
    }

    public function approve(ApproveDtrRequest $request): JsonResponse
    {
        $supervisor = $this->userContext->supervisorByUserId($request->user()->id);

        $updated = $this->attendanceService->approve($supervisor, (int) $request->integer('dtr_log_id'));

        return response()->json([
            'message' => 'DTR approved.',
            'data' => new DtrLogResource($updated->load('student.user', 'approver.user')),
        ]);
    }

    public function reject(RejectDtrRequest $request): JsonResponse
    {
        $supervisor = $this->userContext->supervisorByUserId($request->user()->id);

        $updated = $this->attendanceService->reject(
            $supervisor,
            (int) $request->integer('dtr_log_id'),
            (string) $request->input('remarks')
        );

        return response()->json([
            'message' => 'DTR rejected.',
            'data' => new DtrLogResource($updated->load('student.user', 'approver.user')),
        ]);
    }
}
