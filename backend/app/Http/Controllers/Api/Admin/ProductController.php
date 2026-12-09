<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'brand', 'primaryImage', 'images', 'variants']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', (int) $categoryId);
        }

        $sortBy = $request->string('sort_by')->toString();
        $sortDir = $request->string('sort_dir')->toString() === 'asc' ? 'asc' : 'desc';

        match ($sortBy) {
            'name' => $query->orderBy('name', $sortDir),
            'price' => $query->orderBy('price', $sortDir),
            'stock' => $query->orderBy('stock', $sortDir),
            default => $query->orderByDesc('id'),
        };

        $paginator = $query->paginate(15);

        return response()->json([
            'data' => ProductResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->validated();

        $product = DB::transaction(function () use ($data) {
            $slug = Str::slug($data['name']);
            if (Product::where('slug', $slug)->exists()) {
                $slug .= '-'.strtolower(Str::random(4));
            }

            $product = Product::create([
                'category_id' => $data['category_id'],
                'brand_id' => $data['brand_id'] ?? null,
                'name' => $data['name'],
                'slug' => $slug,
                'sku' => $data['sku'],
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'],
                'price' => $data['price'],
                'compare_at_price' => $data['compare_at_price'] ?? null,
                'stock' => $data['stock'],
                'low_stock_threshold' => $data['low_stock_threshold'] ?? 5,
                'status' => $data['status'],
                'is_featured' => $data['is_featured'] ?? false,
                'is_trending' => $data['is_trending'] ?? false,
            ]);

            if (! empty($data['image_urls'])) {
                foreach ($data['image_urls'] as $index => $url) {
                    $product->images()->create([
                        'url' => $url,
                        'alt_text' => $product->name,
                        'is_primary' => $index === 0,
                        'sort_order' => $index,
                    ]);
                }
            }

            if (! empty($data['variants'])) {
                foreach ($data['variants'] as $variant) {
                    $product->variants()->create([
                        'name' => $variant['name'],
                        'value' => $variant['value'],
                        'sku' => $variant['sku'] ?? null,
                        'price_adjustment' => $variant['price_adjustment'] ?? 0,
                        'stock' => $variant['stock'],
                        'is_active' => true,
                    ]);
                }
            }

            return $product;
        });

        return response()->json([
            'message' => 'Product created successfully.',
            'data' => new ProductResource($product->load(['category', 'brand', 'primaryImage', 'images', 'variants'])),
        ], 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json([
            'data' => new ProductResource($product->load(['category', 'brand', 'primaryImage', 'images', 'variants'])),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($product, $data) {
            $product->update([
                'category_id' => $data['category_id'],
                'brand_id' => $data['brand_id'] ?? null,
                'name' => $data['name'],
                'sku' => $data['sku'],
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'],
                'price' => $data['price'],
                'compare_at_price' => $data['compare_at_price'] ?? null,
                'stock' => $data['stock'],
                'low_stock_threshold' => $data['low_stock_threshold'] ?? 5,
                'status' => $data['status'],
                'is_featured' => $data['is_featured'] ?? false,
                'is_trending' => $data['is_trending'] ?? false,
            ]);

            if (array_key_exists('image_urls', $data)) {
                $product->images()->delete();
                foreach ($data['image_urls'] ?? [] as $index => $url) {
                    $product->images()->create([
                        'url' => $url,
                        'alt_text' => $product->name,
                        'is_primary' => $index === 0,
                        'sort_order' => $index,
                    ]);
                }
            }

            if (array_key_exists('variants', $data)) {
                $product->variants()->delete();
                foreach ($data['variants'] ?? [] as $variant) {
                    $product->variants()->create([
                        'name' => $variant['name'],
                        'value' => $variant['value'],
                        'sku' => $variant['sku'] ?? null,
                        'price_adjustment' => $variant['price_adjustment'] ?? 0,
                        'stock' => $variant['stock'],
                        'is_active' => true,
                    ]);
                }
            }
        });

        return response()->json([
            'message' => 'Product updated successfully.',
            'data' => new ProductResource($product->fresh(['category', 'brand', 'primaryImage', 'images', 'variants'])),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully.',
        ]);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,webp,jpg', 'max:4096'],
        ]);

        $path = $request->file('image')->store('products', 'public');
        $url = rtrim($request->getSchemeAndHttpHost(), '/').'/storage/'.$path;

        return response()->json([
            'message' => 'Image uploaded successfully.',
            'url' => $url,
        ], 201);
    }
}
