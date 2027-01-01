<?php

declare(strict_types=1);

namespace App\MoonShine\Layouts;

use App\Enums\OrderStatus;
use App\Models\CustomerRequest;
use App\Models\Order;
use App\MoonShine\Pages\CarBrandVisibility;
use App\MoonShine\Pages\Dashboard;
use App\MoonShine\Pages\OneCImport;
use App\MoonShine\Pages\StoreCalendar;
use App\MoonShine\Pages\SupplierImport;
use App\MoonShine\Resources\AccessLog\AccessLogResource;
use App\MoonShine\Resources\Attribute\AttributeResource;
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
use App\MoonShine\Resources\Page\PageResource;
use App\MoonShine\Resources\Product\ProductResource;
use App\MoonShine\Resources\PromoCode\PromoCodeResource;
use App\MoonShine\Resources\SeoCollection\SeoCollectionResource;
use App\MoonShine\Resources\ServiceOffer\ServiceOfferResource;
use App\MoonShine\Resources\ServicePrice\ServicePriceResource;
use App\MoonShine\Resources\StoreReview\StoreReviewResource;
use App\MoonShine\Resources\Supplier\SupplierResource;
use App\MoonShine\Resources\SupplierOffer\SupplierOfferResource;
use App\MoonShine\Resources\TradeIn\TradeInResource;
use Illuminate\Support\Facades\Vite;
use MoonShine\AssetManager\Css;
use MoonShine\AssetManager\Js;
use MoonShine\ColorManager\ColorManager;
use MoonShine\ColorManager\Palettes\PurplePalette;
use MoonShine\Contracts\ColorManager\ColorManagerContract;
use MoonShine\Contracts\ColorManager\PaletteContract;
use MoonShine\Laravel\Layouts\AppLayout;
use MoonShine\MenuManager\MenuGroup;
use MoonShine\MenuManager\MenuItem;

final class MoonShineLayout extends AppLayout
{
    /**
     * @var null|class-string<PaletteContract>
     */
    protected ?string $palette = PurplePalette::class;

    protected function assets(): array
    {
        return [
            ...parent::assets(),
            Css::make(Vite::asset('resources/css/admin/tables.css')),
            Js::make(Vite::asset('resources/js/admin/tables.js'))->customAttributes(['type' => 'module']),
        ];
    }

    /**
     * Сверху — ежедневная работа (заказы, заявки), ниже каталог и наполнение
     * сайта, внизу системные разделы MoonShine. Иконки — у всех пунктов,
     * чтобы группы и одиночные пункты выглядели одинаково.
     */
    protected function menu(): array
    {
        $newOrders = Order::query()->where('status', OrderStatus::New)->count();
        $newRequests = CustomerRequest::query()->where('is_processed', false)->count();

        return [
            MenuItem::make(Dashboard::class, 'Главная')->icon('home'),
            // Счётчик новых — видно сразу, без захода на панель. Ставим только
            // ненулевой: пустой badge MoonShine передаёт кнопке как false и падает.
            MenuItem::make(OrderResource::class, 'Заказы')->icon('shopping-cart')
                ->when($newOrders > 0, fn (MenuItem $item): MenuItem => $item->badge($newOrders)),
            MenuItem::make(CustomerRequestResource::class, 'Заявки')->icon('chat-bubble-left-right')
                ->when($newRequests > 0, fn (MenuItem $item): MenuItem => $item->badge($newRequests)),
            MenuItem::make(CustomerResource::class, 'Клиенты')->icon('users'),
            MenuGroup::make('Каталог', [
                MenuItem::make(ProductResource::class, 'Товары')->icon('cube'),
                MenuItem::make(OneCImport::class, 'Загрузка из 1С')->icon('arrow-up-tray'),
                MenuItem::make(CategoryResource::class, 'Категории')->icon('rectangle-stack'),
                MenuItem::make(ManufacturerResource::class, 'Производители')->icon('building-storefront'),
                MenuItem::make(BrandPageResource::class, 'Страницы производителей')->icon('document-text'),
                MenuItem::make(SeoCollectionResource::class, 'SEO-подборки')->icon('tag'),
                MenuItem::make(AttributeResource::class, 'Характеристики')->icon('adjustments-horizontal'),
                MenuItem::make(TradeInResource::class, 'Трейд-ин')->icon('arrow-path'),
            ])->icon('squares-2x2'),
            MenuGroup::make('Поставщики', [
                MenuItem::make(SupplierResource::class, 'Список и настройки')->icon('adjustments-horizontal'),
                MenuItem::make(SupplierOfferResource::class, 'Предложения')->icon('rectangle-stack'),
                MenuItem::make(SupplierImport::class, 'Загрузка прайсов')->icon('arrow-up-tray'),
            ])->icon('truck'),
            MenuGroup::make('Автоподбор АКБ', [
                MenuItem::make(BatteryFitmentResource::class, 'Автомобили и характеристики')->icon('battery-50'),
                MenuItem::make(CarBrandVisibility::class, 'Марки автомобилей')->icon('truck'),
            ])->icon('battery-50'),
            MenuGroup::make('Сайт', [
                MenuItem::make(PromoCodeResource::class, 'Промокоды')->icon('ticket'),
                MenuItem::make(PageResource::class, 'Страницы')->icon('document-text'),
                MenuItem::make(GuideResource::class, 'Гайды')->icon('book-open'),
                MenuItem::make(MenuItemResource::class, 'Меню сайта')->icon('bars-3'),
                MenuItem::make(BannerResource::class, 'Баннеры')->icon('photo'),
                MenuItem::make(DeliveryZoneResource::class, 'Зоны доставки')->icon('truck'),
                MenuItem::make(ServiceOfferResource::class, 'Услуги')->icon('wrench-screwdriver'),
                MenuItem::make(StoreCalendar::class, 'Календарь работы')->icon('clock'),
                MenuItem::make(StoreReviewResource::class, 'Отзывы о магазине')->icon('star'),
                MenuItem::make(ServicePriceResource::class, 'Цены на обслуживание')->icon('banknotes'),
            ])->icon('globe-alt'),
            MenuGroup::make('Система', [
                MenuItem::make(MoonShineUserResource::class, 'Администраторы')->icon('user-group'),
                MenuItem::make(MoonShineUserRoleResource::class, 'Роли')->icon('key'),
                MenuItem::make(AccessLogResource::class, 'Логи запросов')->icon('globe-alt'),
                MenuItem::make(AuthLogResource::class, 'Логи входов')->icon('shield-check'),
            ])->icon('cog-6-tooth'),
        ];
    }

    /**
     * @param  ColorManager  $colorManager
     */
    protected function colors(ColorManagerContract $colorManager): void
    {
        parent::colors($colorManager);

        // $colorManager->primary('#00000');
    }
}
