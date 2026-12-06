<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Order\Pages;

use App\Enums\OrderStatus;
use App\MoonShine\Fields\Money;
use App\MoonShine\Resources\Customer\CustomerResource;
use App\MoonShine\Resources\Order\OrderResource;
use App\MoonShine\Resources\OrderItem\OrderItemResource;
use App\MoonShine\Resources\Product\ProductResource;
use App\Support\Price;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Fields\Relationships\HasMany;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Phone;
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use Throwable;

/**
 * @extends DetailPage<OrderResource>
 */
class OrderDetailPage extends DetailPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make(),
            Date::make('Дата', 'created_at')->format('d.m.Y H:i'),
            Enum::make('Статус', 'status')->attach(OrderStatus::class),
            BelongsTo::make('Клиент (аккаунт)', 'customer', resource: CustomerResource::class),
            Text::make('Имя', 'customer_name'),
            Phone::make('Телефон', 'customer_phone'),
            Email::make('Email', 'customer_email'),
            Text::make('Получение', 'delivery_method'),
            Text::make('Оплата', 'payment_method'),
            Textarea::make('Адрес доставки', 'shipping_address'),
            Textarea::make('Комментарий покупателя', 'comment'),
            Preview::make('Промокод', 'promo_context', fn ($order): string => $order->promo_context ? $order->promo_context['code'].' · '.$order->promo_context['channel'].' · '.$order->promo_context['discount'].' ₽ за аккумулятор' : '—'),
            Preview::make('Общая скидка по промокоду', 'promo_discount', fn ($order): string => isset($order->promo_context['applied_discount']) ? Price::format($order->promo_context['applied_discount']) : '—'),
            Preview::make('Рекламные метки', 'acquisition_context', fn ($order): string => http_build_query($order->acquisition_context ?? $order->promo_context['tracking'] ?? []) ?: '—'),
            Money::make('Сумма', 'total'),
            HasMany::make('Позиции', 'items', resource: OrderItemResource::class)
                ->fields([
                    BelongsTo::make('Товар', 'product', resource: ProductResource::class)->nullable(),
                    Text::make('Название', 'name'),
                    Money::make('Цена', 'price'),
                    Money::make('Скидка за обмен АКБ', 'trade_in_discount'),
                    Number::make('Кол-во', 'quantity'),
                    Money::make('Сумма', 'total'),
                ])
                ->disableOutside(),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons();
    }

    /**
     * @param  TableBuilder  $component
     * @return TableBuilder
     */
    protected function modifyDetailComponent(ComponentContract $component): ComponentContract
    {
        return $component;
    }

    /**
     * @return list<ComponentContract>
     *
     * @throws Throwable
     */
    protected function topLayer(): array
    {
        return [
            ...parent::topLayer(),
        ];
    }

    /**
     * @return list<ComponentContract>
     *
     * @throws Throwable
     */
    protected function mainLayer(): array
    {
        return [
            ...parent::mainLayer(),
        ];
    }

    /**
     * @return list<ComponentContract>
     *
     * @throws Throwable
     */
    protected function bottomLayer(): array
    {
        return [
            ...parent::bottomLayer(),
        ];
    }
}
