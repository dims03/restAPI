<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $permissions = Permission::all();

        return $this->success(PermissionResource::collection($permissions), 'Daftar permission berhasil diambil.');
    }
}