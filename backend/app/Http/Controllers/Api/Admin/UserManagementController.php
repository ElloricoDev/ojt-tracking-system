<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Admin\UserProvisioningService;
use Illuminate\Http\JsonResponse;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly UserProvisioningService $userProvisioningService,
    ) {}

    public function index(): JsonResponse
    {
        $users = $this->userRepository->paginate((int) request()->integer('per_page', 15));

        return response()->json([
            'data' => UserResource::collection($users->items()),
            'meta' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
            ],
        ]);
    }

    public function roles(): JsonResponse
    {
        return response()->json(Role::query()->get());
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $payload = $request->validated();
        $sendVerificationEmail = (bool) ($payload['send_verification_email'] ?? true);
        $markEmailVerified = (bool) ($payload['mark_email_verified'] ?? false);

        unset($payload['send_verification_email'], $payload['mark_email_verified']);

        $user = $this->userProvisioningService->create($payload);

        if ($markEmailVerified && ! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        if ($sendVerificationEmail && ! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json([
            'message' => 'User created.',
            'data' => new UserResource($user->load(['role', 'student', 'supervisor.company'])),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'data' => new UserResource($user->load(['role', 'student', 'supervisor.company'])),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $payload = $request->validated();
        $sendVerificationEmail = (bool) ($payload['send_verification_email'] ?? false);
        $markEmailVerified = array_key_exists('mark_email_verified', $payload)
            ? (bool) $payload['mark_email_verified']
            : null;

        unset($payload['send_verification_email'], $payload['mark_email_verified']);

        $originalEmail = $user->email;
        $payload = array_filter($payload, fn ($value) => $value !== null);
        $updated = $this->userProvisioningService->update($user, $payload);
        $emailChanged = array_key_exists('email', $payload) && $payload['email'] !== $originalEmail;

        if ($markEmailVerified === true && ! $updated->hasVerifiedEmail()) {
            $updated->markEmailAsVerified();
            $updated->refresh();
        }

        if (($emailChanged && $markEmailVerified !== true) || $markEmailVerified === false) {
            $updated->forceFill(['email_verified_at' => null])->save();
            $updated->refresh();
        }

        if (($emailChanged || $sendVerificationEmail) && ! $updated->hasVerifiedEmail()) {
            $updated->sendEmailVerificationNotification();
        }

        return response()->json([
            'message' => 'User updated.',
            'data' => new UserResource($updated->load(['role', 'student', 'supervisor.company'])),
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        $this->userRepository->delete($user);

        return response()->json([
            'message' => 'User deleted.',
        ]);
    }
}
