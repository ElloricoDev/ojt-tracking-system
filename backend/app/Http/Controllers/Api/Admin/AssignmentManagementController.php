<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAssignmentRequest;
use App\Http\Requests\Admin\UpdateAssignmentRequest;
use App\Models\OjtAssignment;
use App\Models\Supervisor;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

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
        $payload = $request->validated();
        $payload['company_id'] = $this->resolveCompanyIdFromSupervisor((int) $payload['supervisor_id']);

        $assignment = OjtAssignment::query()->create($payload);

        return response()->json([
            'message' => 'Assignment created.',
            'data' => $assignment->load(['student.user', 'supervisor.user', 'company']),
        ], 201);
    }

    public function update(UpdateAssignmentRequest $request, OjtAssignment $assignment): JsonResponse
    {
        $payload = $request->validated();
        $supervisorId = (int) ($payload['supervisor_id'] ?? $assignment->supervisor_id);
        $payload['company_id'] = $this->resolveCompanyIdFromSupervisor($supervisorId);

        $assignment->update($payload);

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

    private function resolveCompanyIdFromSupervisor(int $supervisorId): int
    {
        $supervisor = Supervisor::query()->find($supervisorId);

        if (! $supervisor || ! $supervisor->company_id) {
            throw ValidationException::withMessages([
                'supervisor_id' => ['Selected supervisor is not linked to a company.'],
            ]);
        }

        return (int) $supervisor->company_id;
    }
}
