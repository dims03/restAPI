<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\TransactionController;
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

    // Semua yang login boleh lihat kategori & produk
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('categories/{category}', [CategoryController::class, 'show']);
    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/{product}', [ProductController::class, 'show']);

    // Cuma yang punya permission 'manage-categories'/'manage-products'
    Route::middleware('permission:manage-categories')->group(function () {
        Route::post('categories', [CategoryController::class, 'store']);
        Route::put('categories/{category}', [CategoryController::class, 'update']);
        Route::delete('categories/{category}', [CategoryController::class, 'destroy']);
    });

    Route::middleware('permission:manage-products')->group(function () {
        Route::post('products', [ProductController::class, 'store']);
        Route::put('products/{product}', [ProductController::class, 'update']);
        Route::delete('products/{product}', [ProductController::class, 'destroy']);
    });

    // Cuma yang punya permission transaksi
    Route::middleware('permission:create-transactions,view-transactions')->group(function () {
        Route::apiResource('transactions', TransactionController::class)->only(['index', 'store', 'show']);
    });
});
