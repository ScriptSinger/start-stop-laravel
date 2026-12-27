<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
final class CatalogProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $quantity = $this->quantity === null ? null : max(0, (int) $this->quantity);
        $availability = match (true) {
            $quantity === null => 'unknown',
            $quantity > 0 => 'in_stock',
            $this->isAvailableOnOrder() => 'on_order',
            default => 'out_of_stock',
        };

        $price = (int) round($this->displayPrice());
        $exchange = $quantity !== null && $this->canBeOrdered() && $this->hasTradeIn()
            ? (int) round($this->priceFor(true)) : null;

        return [
            'id' => $this->getKey(),
            'sku' => $this->sku,
            'code' => $this->code,
            'name' => $this->name,
            'brand' => $this->manufacturer?->name,
            'url' => route('product.show', $this->resource),
            'specifications' => (object) $this->cardSpecifications()->all(),
            'availability' => $availability,
            'quantity' => $quantity,
            'expected_date' => $availability === 'on_order' ? $this->onOrderDate()?->toDateString() : null,
            'pickup_only' => (bool) $this->is_pickup_only,
            'currency' => 'RUB',
            'price' => $price,
            'special' => $this->hasSpecial(),
            'trade_in' => $exchange === null ? null : [
                'discount' => $price - $exchange,
                'total' => $exchange,
                'case_type' => $this->tradeInType->code,
                'terms_url' => route('page.show', config('shop.trade_in.page_slug')),
            ],
        ];
    }
}
