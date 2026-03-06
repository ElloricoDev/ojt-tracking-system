<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\RespondsWithPagination;
use App\Http\Requests\DailyReport\StoreDailyReportRequest;
use App\Http\Resources\DailyReportResource;
use App\Services\Context\UserContextService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DailyReportController extends Controller
{
    use RespondsWithPagination;

    public function __construct(
        private readonly ReportService $reportService,
        private readonly UserContextService $userContext,
    ) {
    }

    public function store(StoreDailyReportRequest $request): JsonResponse
    {
        $student = $this->userContext->studentByUserId($request->user()->id);

        $report = $this->reportService->createReport($student, $request->validated());

        return response()->json([
            'message' => 'Daily report submitted.',
            'data' => new DailyReportResource($report),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $student = $this->userContext->studentByUserId($request->user()->id);

        $reports = $this->reportService->studentReports($student, (int) $request->integer('per_page', 15));

        return $this->paginatedResponse($reports, DailyReportResource::class);
    }
}
