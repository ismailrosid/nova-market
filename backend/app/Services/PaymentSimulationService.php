<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentSimulationService
{
    public function simulate(Order $order, string $outcome): Order
    {
        if (! in_array($outcome, ['success', 'failed', 'pending'], true)) {
            throw ValidationException::withMessages([
                'outcome' => ['Invalid simulated payment outcome.'],
            ]);
        }

        if ($order->payment_status === 'paid') {
            return $order->load(['items.product.primaryImage', 'shippingMethod', 'payment']);
        }

        return DB::transaction(function () use ($order, $outcome) {
            $payment = $order->payment()->latest()->first();

            if ($outcome === 'success') {
                $payment?->update([
                    'status' => 'paid',
                    'simulated_outcome' => 'success',
                    'paid_at' => now(),
                ]);

                $order->update([
                    'payment_status' => 'paid',
                    'status' => 'processing',
                ]);
            } elseif ($outcome === 'failed') {
                $payment?->update([
                    'status' => 'failed',
                    'simulated_outcome' => 'failed',
                    'paid_at' => null,
                ]);

                $order->update([
                    'payment_status' => 'failed',
                ]);
            } else {
                $payment?->update([
                    'status' => 'pending',
                    'simulated_outcome' => 'pending',
                    'paid_at' => null,
                ]);

                $order->update([
                    'payment_status' => 'pending',
                ]);
            }

            return $order->fresh(['items.product.primaryImage', 'shippingMethod', 'payment']);
        });
    }
}
