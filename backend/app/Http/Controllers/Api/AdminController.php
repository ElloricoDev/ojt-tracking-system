<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DtrRecord;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function interns(Request $request): JsonResponse
    {
        $interns = Student::query()
            ->with(['user.role', 'activeAssignment.supervisor.user', 'activeAssignment.company'])
            ->paginate((int) $request->integer('per_page', 15));

        return response()->json($interns);
    }

    public function dtrReports(Request $request): JsonResponse
    {
        $month = $request->string('month')->toString();
        $internId = $request->integer('intern_id');

        $query = DtrRecord::query()
            ->with('intern.user')
            ->orderByDesc('date');

        if ($month !== '') {
            $target = strlen($month) === 7 ? Carbon::parse($month.'-01') : Carbon::parse($month);
            $query->whereBetween('date', [
                $target->copy()->startOfMonth()->toDateString(),
                $target->copy()->endOfMonth()->toDateString(),
            ]);
        }

        if ($internId > 0) {
            $query->where('intern_id', $internId);
        }

        $report = $query->paginate((int) $request->integer('per_page', 30));

        return response()->json($report);
    }
}
