<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $unitPrice = (float) $this->product->price + (float) ($this->variant?->price_adjustment ?? 0);
        $availableStock = $this->variant ? $this->variant->stock : $this->product->stock;

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_variant_id' => $this->product_variant_id,
            'name' => $this->product->name,
            'slug' => $this->product->slug,
            'brand' => $this->product->brand?->name,
            'image' => $this->product->primaryImage?->url,
            'variant_label' => $this->variant ? "{$this->variant->name}: {$this->variant->value}" : null,
            'unit_price' => round($unitPrice, 2),
            'quantity' => $this->quantity,
            'line_total' => round($unitPrice * $this->quantity, 2),
            'available_stock' => $availableStock,
        ];
    }
}
