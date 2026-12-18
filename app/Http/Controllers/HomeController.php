<?php

namespace App\Http\Controllers;

use App\Enums\BannerPosition;
use App\Enums\ProductSelection;
use App\Models\Banner;
use App\Models\Product;
use App\Models\TradeInType;
use App\Services\Catalog\CategoryWall;
use App\Services\Seo\ShopSeo;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(CategoryWall $categoryWall, ShopSeo $shopSeo): View
    {
        SEOTools::setTitle(config('shop.home_meta.title'), false);
        SEOTools::setDescription(config('shop.home_meta.description'));
        $shopSeo->apply(config('shop.home_meta.description'));

        $slides = Banner::query()->shownAt(BannerPosition::HomeSlider)->get();
        $exchangeBanner = $slides->firstWhere('image', 'catalog/revslider_media_folder/obmen2.png');
        $minimumDiscount = null;
        if ($exchangeBanner) {
            $minimumDiscount = TradeInType::query()->active()->where('amount', '>', 0)->min('amount');
            $slides = $slides->reject(fn (Banner $slide): bool => $slide === $exchangeBanner);
            if ($minimumDiscount !== null) {
                $slides->prepend($exchangeBanner);
            }
        }

        return view('home', [
            'sliderBanners' => $slides,
            'exchangeBanner' => $exchangeBanner,
            'minimumDiscount' => $minimumDiscount,
            'stripBanners' => Banner::query()->shownAt(BannerPosition::HomeStrip)->get(),
            'categoryWall' => $categoryWall->items(),
            'selections' => collect(ProductSelection::cases())->mapWithKeys(fn (ProductSelection $selection): array => [
                $selection->value => Product::query()->inSelection($selection)->visibleOnStorefront()->withCardData()->get(),
            ]),
        ]);
    }
}
