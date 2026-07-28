<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $perPage = min($request->integer('per_page', 15), 100);

        $users = User::query()
            ->with('roles')
            ->latest()
            ->paginate($perPage);

        return $this->successPaginated(
            $users,
            UserResource::collection($users),
            'Daftar user berhasil diambil.'
        );
    }

    public function assignRoles(AssignRoleRequest $request, User $user): JsonResponse
    {
        $user->syncRoles($request->validated('roles'));

        return $this->success(
            new UserResource($user->load('roles')),
            'Role user berhasil diperbarui.'
        );
    }
}