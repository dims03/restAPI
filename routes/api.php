<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1'); // Limit login attempts to 5 per minute

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn(Request $request) => response()->json([
        'success' => true,
        'data' => $request->user()->load('roles', 'permissions'),
    ]));
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('categories/{category}', [CategoryController::class, 'show']);
    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/{product}', [ProductController::class, 'show']);

    //permission 'manage-categories'/'manage-products'
    Route::middleware('permission:manage-categories,sanctum')->group(function () {
        Route::post('categories', [CategoryController::class, 'store']);
        Route::put('categories/{category}', [CategoryController::class, 'update']);
        Route::delete('categories/{category}', [CategoryController::class, 'destroy']);
    });

    Route::middleware('permission:manage-products,sanctum')->group(function () {
        Route::post('products', [ProductController::class, 'store']);
        Route::put('products/{product}', [ProductController::class, 'update']);
        Route::delete('products/{product}', [ProductController::class, 'destroy']);
    });

    //permission transaksi
    Route::middleware('permission:create-transactions|view-transactions,sanctum')->group(function () {
        Route::apiResource('transactions', TransactionController::class)->only(['index', 'store', 'show']);
    });

    //permission 'manage-roles' — kelola role & permission
    Route::middleware('permission:manage-roles,sanctum')->group(function () {
        Route::get('roles', [RoleController::class, 'index']);
        Route::post('roles', [RoleController::class, 'store']);
        Route::get('roles/{role}', [RoleController::class, 'show']);
        Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions']);
        Route::delete('roles/{role}', [RoleController::class, 'destroy']);

        Route::get('permissions', [PermissionController::class, 'index']);
    });

    //permission 'manage-users' — kelola user & assign role
    Route::middleware('permission:manage-users,sanctum')->group(function () {
        Route::get('users', [UserController::class, 'index']);
        Route::put('users/{user}/roles', [UserController::class, 'assignRoles']);
    });

//     Route::get('/debug-permission', function (Request $request) {
//     return response()->json([
//         'user' => $request->user()->email,
//         'guard_used' => 'sanctum',
//         'roles' => $request->user()->getRoleNames(),
//         'has_permission' => $request->user()->hasPermissionTo('manage-roles', 'sanctum'),
//     ]);
// })->middleware('auth:sanctum');
});