<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::where('role', 'customer')
            ->withCount('orders')
            ->withSum('orders as total_spent', 'total');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $sortBy = $request->string('sort_by')->toString();
        $sortDir = $request->string('sort_dir')->toString() === 'asc' ? 'asc' : 'desc';

        match ($sortBy) {
            'name' => $query->orderBy('name', $sortDir),
            'orders_count' => $query->orderBy('orders_count', $sortDir),
            'total_spent' => $query->orderBy('total_spent', $sortDir),
            'created_at' => $query->orderBy('created_at', $sortDir),
            default => $query->latest(),
        };

        $paginator = $query->paginate(15);

        $data = collect($paginator->items())->map(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'orders_count' => $user->orders_count,
            'total_spent' => round((float) ($user->total_spent ?? 0), 2),
            'created_at' => $user->created_at?->toISOString(),
        ]);

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(User $customer): JsonResponse
    {
        abort_if($customer->role !== 'customer', 404);

        $orders = $customer->orders()
            ->with(['payment', 'shippingMethod', 'items'])
            ->latest()
            ->get();

        return response()->json([
            'customer' => new UserResource($customer),
            'addresses' => $customer->addresses,
            'orders' => OrderResource::collection($orders),
        ]);
    }
}
