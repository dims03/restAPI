<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $perPage = min($request->integer('per_page', 15), 100);

        $products = Product::query()
            ->with('category:id,name')
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
            ->latest()
            ->paginate($perPage);

        return $this->successPaginated(
            $products,
            ProductResource::collection($products),
            'Daftar produk berhasil diambil.'
        );
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create($request->toDto());

        return $this->success(new ProductResource($product->load('category')), 'Produk berhasil dibuat.', 201);
    }

    public function show(Product $product): JsonResponse
    {
        return $this->success(new ProductResource($product->load('category')), 'Detail produk berhasil diambil.');
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $product->update($request->toDto());

        return $this->success(new ProductResource($product->load('category')), 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return $this->success(message: 'Produk berhasil dihapus.');
    }
}