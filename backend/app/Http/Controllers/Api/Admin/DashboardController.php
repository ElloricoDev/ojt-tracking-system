<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardAnalyticsService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardAnalyticsService $dashboardAnalytics)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json($this->dashboardAnalytics->adminPayload());
    }
}
