<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ProductReviewResource;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'brand', 'primaryImage'])
            ->where('status', 'active');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($category = $request->string('category')->trim()->toString()) {
            $query->whereHas('category', function ($q) use ($category) {
                $q->where('slug', $category)->orWhere('id', $category);
            });
        }

        if ($brand = $request->string('brand')->trim()->toString()) {
            $query->whereHas('brand', function ($q) use ($brand) {
                $q->where('slug', $brand)->orWhere('id', $brand);
            });
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->input('max_price'));
        }

        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        if ($request->boolean('trending')) {
            $query->where('is_trending', true);
        }

        $sort = $request->string('sort', 'popularity')->toString();
        match ($sort) {
            'newest' => $query->latest(),
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            default => $query->orderByDesc('sold_count')->orderByDesc('is_featured'),
        };

        $perPage = min(max((int) $request->input('per_page', 12), 1), 48);
        $paginator = $query->paginate($perPage);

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

    public function show(string $slug): JsonResponse
    {
        $product = Product::with([
            'category',
            'brand',
            'primaryImage',
            'images',
            'variants' => fn ($q) => $q->where('is_active', true),
            'reviews.user',
        ])
            ->where('status', 'active')
            ->where(fn ($q) => $q->where('slug', $slug)->orWhere('id', is_numeric($slug) ? (int) $slug : 0))
            ->firstOrFail();

        $related = Product::with(['category', 'brand', 'primaryImage'])
            ->where('status', 'active')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->orderByDesc('sold_count')
            ->take(4)
            ->get();

        return response()->json([
            'data' => new ProductResource($product),
            'related' => ProductResource::collection($related),
        ]);
    }

    public function storeReview(StoreReviewRequest $request, Product $product): JsonResponse
    {
        $review = ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $request->user()->id,
            'rating' => $request->integer('rating'),
            'title' => $request->input('title'),
            'comment' => $request->string('comment')->toString(),
            'is_verified_purchase' => $request->user()->orders()
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                ->exists(),
        ]);

        $avg = $product->reviews()->avg('rating');
        $count = $product->reviews()->count();
        $product->update([
            'rating_avg' => round((float) $avg, 2),
            'rating_count' => $count,
        ]);

        return response()->json([
            'message' => 'Review submitted successfully.',
            'data' => new ProductReviewResource($review->load('user')),
        ], 201);
    }
}
