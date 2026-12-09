<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function overview(): JsonResponse
    {
        $totalProducts = Product::count();
        $totalCustomers = User::where('role', 'customer')->count();
        $totalOrders = Order::count();
        $totalSales = (float) Order::where('payment_status', 'paid')->sum('total');
        $lowStockCount = Product::whereColumn('stock', '<=', 'low_stock_threshold')->count();

        $recentOrders = Order::with(['user', 'payment'])
            ->latest()
            ->take(6)
            ->get();

        $bestSelling = Product::with(['category', 'primaryImage'])
            ->orderByDesc('sold_count')
            ->take(5)
            ->get();

        return response()->json([
            'stats' => [
                'total_products' => $totalProducts,
                'total_customers' => $totalCustomers,
                'total_orders' => $totalOrders,
                'total_sales' => round($totalSales, 2),
                'low_stock_count' => $lowStockCount,
            ],
            'recent_orders' => OrderResource::collection($recentOrders),
            'best_selling_products' => ProductResource::collection($bestSelling),
        ]);
    }
}
