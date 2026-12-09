<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateInventoryRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'brand', 'primaryImage']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        $filter = $request->string('stock_filter')->toString();
        if ($filter === 'low') {
            $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock_threshold');
        } elseif ($filter === 'out') {
            $query->where('stock', '<=', 0);
        } elseif ($filter === 'in') {
            $query->where('stock', '>', 0);
        }

        $sortBy = $request->string('sort_by')->toString();
        $sortDir = $request->string('sort_dir')->toString() === 'desc' ? 'desc' : 'asc';

        match ($sortBy) {
            'name' => $query->orderBy('name', $sortDir),
            'stock' => $query->orderBy('stock', $sortDir),
            default => $query->orderBy('stock', 'asc'),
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

    public function update(UpdateInventoryRequest $request, Product $product): JsonResponse
    {
        $data = $request->validated();

        $product->update([
            'stock' => $data['stock'],
            'low_stock_threshold' => $data['low_stock_threshold'] ?? $product->low_stock_threshold,
        ]);

        return response()->json([
            'message' => 'Inventory updated successfully.',
            'data' => new ProductResource($product->fresh(['category', 'brand', 'primaryImage'])),
        ]);
    }
}
