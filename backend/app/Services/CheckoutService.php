<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function placeOrder(Cart $cart, array $data, ?User $user): Order
    {
        $cart->load(['items.product', 'items.variant']);

        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => ['Your shopping cart is empty.'],
            ]);
        }

        $shippingMethod = ShippingMethod::where('is_active', true)
            ->findOrFail($data['shipping_method_id']);

        return DB::transaction(function () use ($cart, $data, $user, $shippingMethod) {
            $subtotal = 0;
            $preparedItems = [];

            foreach ($cart->items as $cartItem) {
                $product = Product::where('id', $cartItem->product_id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if (! $product) {
                    throw ValidationException::withMessages([
                        'cart' => ['One or more products in your cart are no longer available.'],
                    ]);
                }

                $variant = null;
                if ($cartItem->product_variant_id) {
                    $variant = ProductVariant::where('id', $cartItem->product_variant_id)
                        ->where('product_id', $product->id)
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();

                    if (! $variant) {
                        throw ValidationException::withMessages([
                            'cart' => ["Selected variant for {$product->name} is no longer available."],
                        ]);
                    }
                }

                $availableStock = $variant ? $variant->stock : $product->stock;
                if ($cartItem->quantity > $availableStock) {
                    throw ValidationException::withMessages([
                        'cart' => ["Insufficient stock for {$product->name}. Available: {$availableStock}."],
                    ]);
                }

                $unitPrice = (float) $product->price + (float) ($variant?->price_adjustment ?? 0);
                $lineTotal = round($unitPrice * $cartItem->quantity, 2);
                $subtotal += $lineTotal;

                if ($variant) {
                    $variant->decrement('stock', $cartItem->quantity);
                }
                $product->decrement('stock', min($product->stock, $cartItem->quantity));
                $product->increment('sold_count', $cartItem->quantity);

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'variant_label' => $variant ? "{$variant->name}: {$variant->value}" : null,
                    'sku' => $variant?->sku ?: $product->sku,
                    'unit_price' => $unitPrice,
                    'quantity' => $cartItem->quantity,
                    'line_total' => $lineTotal,
                ];
            }

            $shippingCost = (float) $shippingMethod->price;
            $total = round($subtotal + $shippingCost, 2);

            $order = Order::create([
                'order_number' => 'NM-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                'user_id' => $user?->id,
                'shipping_method_id' => $shippingMethod->id,
                'recipient_name' => $data['recipient_name'],
                'recipient_email' => $data['recipient_email'],
                'recipient_phone' => $data['recipient_phone'],
                'shipping_address' => $data['shipping_address'],
                'shipping_city' => $data['shipping_city'],
                'shipping_state' => $data['shipping_state'],
                'shipping_postal_code' => $data['shipping_postal_code'],
                'shipping_country' => $data['shipping_country'] ?? 'Indonesia',
                'subtotal' => round($subtotal, 2),
                'shipping_cost' => $shippingCost,
                'discount_amount' => 0,
                'total' => $total,
                'status' => 'pending',
                'payment_status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($preparedItems as $itemData) {
                $itemData['order_id'] = $order->id;
                OrderItem::create($itemData);
            }

            Payment::create([
                'order_id' => $order->id,
                'payment_method' => $data['payment_method'],
                'transaction_reference' => 'SIM-'.strtoupper(Str::random(12)),
                'amount' => $total,
                'status' => 'pending',
                'simulated_outcome' => null,
                'metadata' => [
                    'gateway' => 'nova-payment-simulator',
                    'initiated_at' => now()->toIso8601String(),
                ],
            ]);

            $cart->items()->delete();

            return $order->load(['items.product.primaryImage', 'shippingMethod', 'payment']);
        });
    }
}
