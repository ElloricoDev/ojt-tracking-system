<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Context\UserContextService;
use App\Services\DashboardAnalyticsService;
use Illuminate\Http\JsonResponse;

class StudentDashboardController extends Controller
{
    public function __construct(
        private readonly UserContextService $userContext,
        private readonly DashboardAnalyticsService $dashboardAnalytics,
    )
    {
    }

    public function index(): JsonResponse
    {
        $student = $this->userContext->studentByUserId((int) auth()->id());
        $payload = $this->dashboardAnalytics->studentPayload($student);

        return response()->json($payload);
    }
}
