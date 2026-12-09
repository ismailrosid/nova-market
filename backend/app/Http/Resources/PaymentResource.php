<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_method' => $this->payment_method,
            'transaction_reference' => $this->transaction_reference,
            'amount' => (float) $this->amount,
            'status' => $this->status,
            'simulated_outcome' => $this->simulated_outcome,
            'paid_at' => $this->paid_at?->toISOString(),
        ];
    }
}
