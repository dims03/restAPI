<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignPermissionRequest;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Resources\RoleResource;
use App\Traits\ApiResponse;
use Dedoc\Scramble\Attributes\BodyParameter;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $roles = Role::with('permissions')->get();

        return $this->success(RoleResource::collection($roles), 'Daftar role berhasil diambil.');
    }

    #[BodyParameter('name', description: 'Nama role baru.', type: 'string', required: true, example: 'supervisor')]
    #[BodyParameter('permissions', description: 'Daftar nama permission yang di-assign ke role ini.', type: 'array', required: false, example: ['view-transactions', 'view-reports'])]
    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = Role::create(['name' => $request->validated('name')]);

        if ($request->filled('permissions')) {
            $role->syncPermissions($request->validated('permissions'));
        }

        return $this->success(new RoleResource($role->load('permissions')), 'Role berhasil dibuat.', 201);
    }

    public function show(Role $role): JsonResponse
    {
        return $this->success(new RoleResource($role->load('permissions')), 'Detail role berhasil diambil.');
    }

    public function updatePermissions(AssignPermissionRequest $request, Role $role): JsonResponse
    {
        $role->syncPermissions($request->validated('permissions'));

        return $this->success(new RoleResource($role->load('permissions')), 'Permission role berhasil diperbarui.');
    }

    public function destroy(Role $role): JsonResponse
    {
        if (in_array($role->name, ['admin', 'kasir'], true)) {
            return $this->error('Role bawaan sistem tidak boleh dihapus.', 422);
        }

        $role->delete();

        return $this->success(message: 'Role berhasil dihapus.');
    }
}