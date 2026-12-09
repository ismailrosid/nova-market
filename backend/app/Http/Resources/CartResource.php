<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $items = $this->items->map(function ($item) {
            $unitPrice = (float) $item->product->price + (float) ($item->variant?->price_adjustment ?? 0);

            return $unitPrice * $item->quantity;
        });

        return [
            'id' => $this->id,
            'session_token' => $this->session_token,
            'items' => CartItemResource::collection($this->items),
            'item_count' => $this->items->sum('quantity'),
            'subtotal' => round($items->sum(), 2),
        ];
    }
}
