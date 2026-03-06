<?php

namespace App\Http\Controllers\Api\Supervisor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\RespondsWithPagination;
use App\Http\Resources\DailyReportResource;
use App\Http\Resources\StudentResource;
use App\Services\Context\UserContextService;
use App\Services\DashboardAnalyticsService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    use RespondsWithPagination;

    public function __construct(
        private readonly ReportService $reportService,
        private readonly UserContextService $userContext,
        private readonly DashboardAnalyticsService $dashboardAnalytics,
    )
    {
    }

    public function index(): JsonResponse
    {
        $supervisor = $this->userContext->supervisorByUserId((int) auth()->id());
        $payload = $this->dashboardAnalytics->supervisorPayload($supervisor);

        return response()->json([
            'stats' => $payload['stats'],
            'interns' => StudentResource::collection($payload['interns']),
            'recent_reports' => DailyReportResource::collection($payload['recent_reports']),
        ]);
    }

    public function reports(): JsonResponse
    {
        $supervisor = $this->userContext->supervisorByUserId((int) auth()->id());

        $reports = $this->reportService->supervisorReports($supervisor->id, (int) request()->integer('per_page', 15));

        return $this->paginatedResponse($reports, DailyReportResource::class);
    }
}
