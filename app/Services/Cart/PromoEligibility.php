<?php

namespace App\Services\Cart;

use App\Models\Category;
use App\Models\Product;

class PromoEligibility
{
    /** @return array<int> */
    public function categoryIds(): array
    {
        return Category::query()->where('promo_eligible', true)->get()
            ->flatMap(fn (Category $category): array => $category->treeIds())
            ->unique()->all();
    }

    /** @param array<int> $categoryIds */
    public function includes(Product $product, array $categoryIds): bool
    {
        $product->loadMissing('categories');

        return $product->categories->contains(fn (Category $category): bool => in_array($category->id, $categoryIds, true));
    }
}
