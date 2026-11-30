<?php

namespace App\View\Composers;

use App\Services\SavedProducts\Compare;
use App\Services\SavedProducts\Wishlist;
use Illuminate\View\View;

/**
 * Счётчики закладок и сравнения в шапке и id товаров в них (для отметки
 * кнопок на карточках).
 */
class SavedProductsCountComposer
{
    public function __construct(
        private readonly Wishlist $wishlist,
        private readonly Compare $compare,
    ) {}

    public function compose(View $view): void
    {
        $wishlistIds = $this->wishlist->productIds();
        $compareIds = $this->compare->productIds();

        $view->with([
            'wishlistCount' => count($wishlistIds),
            'compareCount' => count($compareIds),
            'wishlistIds' => $wishlistIds,
            'compareIds' => $compareIds,
        ]);
    }
}
