<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAssignmentRequest;
use App\Http\Requests\Admin\UpdateAssignmentRequest;
use App\Models\OjtAssignment;
use Illuminate\Http\JsonResponse;

class AssignmentManagementController extends Controller
{
    public function index(): JsonResponse
    {
        $assignments = OjtAssignment::query()
            ->with(['student.user', 'supervisor.user', 'company'])
            ->latest()
            ->paginate((int) request()->integer('per_page', 15));

        return response()->json($assignments);
    }

    public function store(StoreAssignmentRequest $request): JsonResponse
    {
        $assignment = OjtAssignment::query()->create($request->validated());

        return response()->json([
            'message' => 'Assignment created.',
            'data' => $assignment->load(['student.user', 'supervisor.user', 'company']),
        ], 201);
    }

    public function update(UpdateAssignmentRequest $request, OjtAssignment $assignment): JsonResponse
    {
        $assignment->update($request->validated());

        return response()->json([
            'message' => 'Assignment updated.',
            'data' => $assignment->load(['student.user', 'supervisor.user', 'company']),
        ]);
    }

    public function destroy(OjtAssignment $assignment): JsonResponse
    {
        $assignment->delete();

        return response()->json([
            'message' => 'Assignment deleted.',
        ]);
    }
}
