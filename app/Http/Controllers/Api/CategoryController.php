<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $perPage = min($request->integer('per_page', 15), 100);

        $categories = Category::query()
            ->latest()
            ->paginate($perPage);

        return $this->successPaginated(
            $categories,
            CategoryResource::collection($categories),
            'Daftar kategori berhasil diambil.'
        );
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->toDto());

        return $this->success(new CategoryResource($category), 'Kategori berhasil dibuat.', 201);
    }

    public function show(Category $category): JsonResponse
    {
        return $this->success(new CategoryResource($category), 'Detail kategori berhasil diambil.');
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $category->update($request->toDto());

        return $this->success(new CategoryResource($category), 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): JsonResponse
    {
        $category->delete();

        return $this->success(message: 'Kategori berhasil dihapus.');
    }
}
