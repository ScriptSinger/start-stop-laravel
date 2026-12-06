<?php

namespace App\Services\Cart;

use App\Models\Product;

/**
 * Строка корзины с ценой, посчитанной заново из товара (не из сессии).
 */
final readonly class CartLine
{
    public function __construct(
        public Product $product,
        public int $quantity,
        public bool $tradeIn,
        public float $promoAmount = 0,
        public bool $promoEligible = false,
    ) {}

    public function unitPrice(): float
    {
        return max(0, $this->product->priceFor($this->tradeIn) - $this->promoDiscount());
    }

    public function promoDiscount(): float
    {
        if ($this->promoAmount <= 0 || ! $this->promoEligible) {
            return 0;
        }

        return min($this->promoAmount, $this->product->priceFor($this->tradeIn));
    }

    public function tradeInDiscount(): ?float
    {
        return $this->tradeIn && $this->product->hasTradeIn()
            ? $this->product->tradeInDiscount()
            : null;
    }

    public function total(): float
    {
        return $this->unitPrice() * $this->quantity;
    }

    public function originalTotal(): float
    {
        $price = $this->product->hasSpecial() ? (float) $this->product->price : $this->product->displayPrice();

        return $price * $this->quantity;
    }

    public function availability(): string
    {
        return match (true) {
            $this->product->quantity > 0 => 'in_stock',
            $this->product->isAvailableOnOrder() => 'on_order',
            default => 'out_of_stock',
        };
    }
}
