<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function resolveCart(Request $request): Cart
    {
        $user = $request->user('sanctum');
        $sessionToken = $request->header('X-Cart-Token');

        if ($user) {
            $cart = Cart::firstOrCreate(['user_id' => $user->id]);

            if ($sessionToken) {
                $this->mergeGuestCart($sessionToken, $cart);
            }

            return $cart->load($this->cartRelations());
        }

        if (! $sessionToken) {
            $sessionToken = (string) Str::uuid();
        }

        $cart = Cart::firstOrCreate(['session_token' => $sessionToken]);

        return $cart->load($this->cartRelations());
    }

    public function mergeGuestCart(string $sessionToken, Cart $userCart): void
    {
        $guestCart = Cart::where('session_token', $sessionToken)
            ->whereNull('user_id')
            ->with('items')
            ->first();

        if (! $guestCart) {
            return;
        }

        foreach ($guestCart->items as $guestItem) {
            $existing = $userCart->items()
                ->where('product_id', $guestItem->product_id)
                ->where('product_variant_id', $guestItem->product_variant_id)
                ->first();

            if ($existing) {
                $existing->update([
                    'quantity' => $existing->quantity + $guestItem->quantity,
                ]);
            } else {
                $userCart->items()->create([
                    'product_id' => $guestItem->product_id,
                    'product_variant_id' => $guestItem->product_variant_id,
                    'quantity' => $guestItem->quantity,
                ]);
            }
        }

        $guestCart->delete();
    }

    public function addItem(Cart $cart, int $productId, ?int $variantId, int $quantity): Cart
    {
        $product = Product::where('status', 'active')->findOrFail($productId);
        $variant = null;

        if ($variantId) {
            $variant = ProductVariant::where('product_id', $product->id)
                ->where('is_active', true)
                ->findOrFail($variantId);
        }

        $availableStock = $variant ? $variant->stock : $product->stock;

        $existing = $cart->items()
            ->where('product_id', $product->id)
            ->where('product_variant_id', $variant?->id)
            ->first();

        $newQty = ($existing?->quantity ?? 0) + $quantity;

        if ($newQty > $availableStock) {
            throw ValidationException::withMessages([
                'quantity' => ["Only {$availableStock} unit(s) available in stock."],
            ]);
        }

        if ($existing) {
            $existing->update(['quantity' => $newQty]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $quantity,
            ]);
        }

        return $cart->fresh($this->cartRelations());
    }

    public function updateItem(Cart $cart, int $itemId, int $quantity): Cart
    {
        /** @var CartItem $item */
        $item = $cart->items()->with(['product', 'variant'])->findOrFail($itemId);

        if ($quantity <= 0) {
            $item->delete();

            return $cart->fresh($this->cartRelations());
        }

        $availableStock = $item->variant ? $item->variant->stock : $item->product->stock;

        if ($quantity > $availableStock) {
            throw ValidationException::withMessages([
                'quantity' => ["Only {$availableStock} unit(s) available in stock."],
            ]);
        }

        $item->update(['quantity' => $quantity]);

        return $cart->fresh($this->cartRelations());
    }

    public function removeItem(Cart $cart, int $itemId): Cart
    {
        $cart->items()->where('id', $itemId)->delete();

        return $cart->fresh($this->cartRelations());
    }

    public function clear(Cart $cart): Cart
    {
        $cart->items()->delete();

        return $cart->fresh($this->cartRelations());
    }

    public function attachUserCart(?User $user, ?string $sessionToken): void
    {
        if (! $user || ! $sessionToken) {
            return;
        }

        $userCart = Cart::firstOrCreate(['user_id' => $user->id]);
        $this->mergeGuestCart($sessionToken, $userCart);
    }

    private function cartRelations(): array
    {
        return [
            'items.product.primaryImage',
            'items.product.brand',
            'items.variant',
        ];
    }
}
