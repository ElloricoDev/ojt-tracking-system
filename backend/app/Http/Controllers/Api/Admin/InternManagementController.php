<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Models\Supervisor;
use Illuminate\Http\JsonResponse;

class InternManagementController extends Controller
{
    public function students(): JsonResponse
    {
        $students = Student::query()
            ->with(['user', 'activeAssignment.company', 'activeAssignment.supervisor.user'])
            ->paginate((int) request()->integer('per_page', 15));

        return response()->json([
            'data' => StudentResource::collection($students->items()),
            'meta' => [
                'current_page' => $students->currentPage(),
                'per_page' => $students->perPage(),
                'total' => $students->total(),
                'last_page' => $students->lastPage(),
            ],
        ]);
    }

    public function supervisors(): JsonResponse
    {
        $supervisors = Supervisor::query()
            ->with(['user.role', 'company'])
            ->paginate((int) request()->integer('per_page', 15));

        return response()->json($supervisors);
    }
}
