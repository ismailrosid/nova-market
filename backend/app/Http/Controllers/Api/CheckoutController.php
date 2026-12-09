<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\SimulatePaymentRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PaymentSimulationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CheckoutService $checkoutService,
        private readonly PaymentSimulationService $paymentService,
    ) {}

    public function placeOrder(CheckoutRequest $request): JsonResponse
    {
        $cart = $this->cartService->resolveCart($request);
        $order = $this->checkoutService->placeOrder(
            $cart,
            $request->validated(),
            $request->user('sanctum')
        );

        return response()->json([
            'message' => 'Order placed. Proceed to payment simulation.',
            'data' => new OrderResource($order),
        ], 201);
    }

    public function simulatePayment(SimulatePaymentRequest $request, string $orderNumber): JsonResponse
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        if ($order->user_id && $request->user('sanctum')?->id !== $order->user_id && ! $request->user('sanctum')?->isAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $updated = $this->paymentService->simulate($order, $request->string('outcome')->toString());

        return response()->json([
            'message' => 'Payment simulation processed.',
            'data' => new OrderResource($updated),
        ]);
    }

    public function showOrderByNumber(Request $request, string $orderNumber): JsonResponse
    {
        $order = Order::with(['items.product.primaryImage', 'shippingMethod', 'payment'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        if ($order->user_id && $request->user('sanctum')?->id !== $order->user_id && ! $request->user('sanctum')?->isAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json([
            'data' => new OrderResource($order),
        ]);
    }
}
