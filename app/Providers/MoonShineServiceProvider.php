<?php

declare(strict_types=1);

namespace App\Providers;

use App\MoonShine\Pages\CarBrandVisibility;
use App\MoonShine\Pages\OneCImport;
use App\MoonShine\Pages\StoreCalendar;
use App\MoonShine\Pages\SupplierImport;
use App\MoonShine\Resources\AccessLog\AccessLogResource;
use App\MoonShine\Resources\Attribute\AttributeResource;
use App\MoonShine\Resources\AttributeValue\AttributeValueResource;
use App\MoonShine\Resources\AuthLog\AuthLogResource;
use App\MoonShine\Resources\Banner\BannerResource;
use App\MoonShine\Resources\BatteryFitment\BatteryFitmentResource;
use App\MoonShine\Resources\BrandPage\BrandPageResource;
use App\MoonShine\Resources\Category\CategoryResource;
use App\MoonShine\Resources\Customer\CustomerResource;
use App\MoonShine\Resources\CustomerRequest\CustomerRequestResource;
use App\MoonShine\Resources\DeliveryZone\DeliveryZoneResource;
use App\MoonShine\Resources\Guide\GuideResource;
use App\MoonShine\Resources\Manufacturer\ManufacturerResource;
use App\MoonShine\Resources\MenuItem\MenuItemResource;
use App\MoonShine\Resources\MoonShineUser\MoonShineUserResource;
use App\MoonShine\Resources\MoonShineUserRole\MoonShineUserRoleResource;
use App\MoonShine\Resources\Order\OrderResource;
use App\MoonShine\Resources\OrderItem\OrderItemResource;
use App\MoonShine\Resources\Page\PageResource;
use App\MoonShine\Resources\Product\ProductResource;
use App\MoonShine\Resources\ProductImage\ProductImageResource;
use App\MoonShine\Resources\PromoCode\PromoCodeResource;
use App\MoonShine\Resources\SeoCollection\SeoCollectionResource;
use App\MoonShine\Resources\ServiceOffer\ServiceOfferResource;
use App\MoonShine\Resources\ServicePrice\ServicePriceResource;
use App\MoonShine\Resources\StoreReview\StoreReviewResource;
use App\MoonShine\Resources\Supplier\SupplierResource;
use App\MoonShine\Resources\SupplierOffer\SupplierOfferResource;
use App\MoonShine\Resources\TradeIn\TradeInResource;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;

class MoonShineServiceProvider extends ServiceProvider
{
    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $core
            ->resources([
                MoonShineUserResource::class,
                MoonShineUserRoleResource::class,
                ProductResource::class,
                PromoCodeResource::class,
                CategoryResource::class,
                BatteryFitmentResource::class,
                ManufacturerResource::class,
                BrandPageResource::class,
                SeoCollectionResource::class,
                SupplierResource::class,
                SupplierOfferResource::class,
                AttributeResource::class,
                AttributeValueResource::class,
                OrderResource::class,
                OrderItemResource::class,
                CustomerResource::class,
                PageResource::class,
                GuideResource::class,
                TradeInResource::class,
                DeliveryZoneResource::class,
                ServiceOfferResource::class,
                ServicePriceResource::class,
                StoreReviewResource::class,
                ProductImageResource::class,
                MenuItemResource::class,
                CustomerRequestResource::class,
                BannerResource::class,
                AccessLogResource::class,
                AuthLogResource::class,
            ])
            ->pages([
                ...$core->getConfig()->getPages(),
                OneCImport::class,
                CarBrandVisibility::class,
                StoreCalendar::class,
                SupplierImport::class,
            ]);
    }
}
