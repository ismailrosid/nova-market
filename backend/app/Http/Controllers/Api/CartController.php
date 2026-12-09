<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function show(Request $request): JsonResponse
    {
        $cart = $this->cartService->resolveCart($request);

        return response()->json([
            'data' => new CartResource($cart),
        ])->header('X-Cart-Token', $cart->session_token ?? '');
    }

    public function addItem(AddCartItemRequest $request): JsonResponse
    {
        $cart = $this->cartService->resolveCart($request);
        $updated = $this->cartService->addItem(
            $cart,
            $request->integer('product_id'),
            $request->filled('product_variant_id') ? $request->integer('product_variant_id') : null,
            $request->integer('quantity')
        );

        return response()->json([
            'message' => 'Item added to cart.',
            'data' => new CartResource($updated),
        ])->header('X-Cart-Token', $updated->session_token ?? '');
    }

    public function updateItem(UpdateCartItemRequest $request, int $itemId): JsonResponse
    {
        $cart = $this->cartService->resolveCart($request);
        $updated = $this->cartService->updateItem($cart, $itemId, $request->integer('quantity'));

        return response()->json([
            'message' => 'Cart updated.',
            'data' => new CartResource($updated),
        ])->header('X-Cart-Token', $updated->session_token ?? '');
    }

    public function removeItem(Request $request, int $itemId): JsonResponse
    {
        $cart = $this->cartService->resolveCart($request);
        $updated = $this->cartService->removeItem($cart, $itemId);

        return response()->json([
            'message' => 'Item removed from cart.',
            'data' => new CartResource($updated),
        ])->header('X-Cart-Token', $updated->session_token ?? '');
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->cartService->resolveCart($request);
        $updated = $this->cartService->clear($cart);

        return response()->json([
            'message' => 'Cart cleared.',
            'data' => new CartResource($updated),
        ]);
    }
}
