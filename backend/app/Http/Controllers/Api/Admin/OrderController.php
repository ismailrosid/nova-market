<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['user', 'payment', 'shippingMethod'])->withCount('items');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('recipient_email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($paymentStatus = $request->string('payment_status')->trim()->toString()) {
            $query->where('payment_status', $paymentStatus);
        }

        $sortBy = $request->string('sort_by')->toString();
        $sortDir = $request->string('sort_dir')->toString() === 'asc' ? 'asc' : 'desc';

        match ($sortBy) {
            'created_at' => $query->orderBy('created_at', $sortDir),
            'total' => $query->orderBy('total', $sortDir),
            default => $query->latest(),
        };

        $paginator = $query->paginate(15);

        return response()->json([
            'data' => OrderResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json([
            'data' => new OrderResource($order->load(['user', 'items.product.primaryImage', 'shippingMethod', 'payment'])),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $order->update([
            'status' => $request->string('status')->toString(),
        ]);

        return response()->json([
            'message' => 'Order status updated successfully.',
            'data' => new OrderResource($order->fresh(['user', 'items.product.primaryImage', 'shippingMethod', 'payment'])),
        ]);
    }
}
