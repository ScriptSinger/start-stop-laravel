<?php

namespace App\Actions;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Jobs\SendOrderToTelegram;
use App\Models\Customer;
use App\Models\Order;
use App\Services\Cart\CartLine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Размещение заказа с сайта. Цены — из строк корзины, т.е. посчитанные
 * заново из товаров; в заказ пишется их снимок (название, цена, скидка).
 */
class PlaceOrder
{
    /**
     * @param  Collection<int, CartLine>  $lines
     * @param  array{name: string, phone: string, email: ?string, address: ?string, comment: ?string}  $contact
     *
     * Без способа получения и оплаты — быстрый заказ: их уточнит менеджер по телефону.
     * С покупателем — заказ попадёт в его историю заказов в личном кабинете.
     */
    public function handle(Collection $lines, ?DeliveryMethod $delivery, ?PaymentMethod $payment, array $contact, ?Customer $customer = null, ?string $metrikaClientId = null, ?array $promoContext = null, ?array $acquisitionContext = null): Order
    {
        return DB::transaction(function () use ($lines, $delivery, $payment, $contact, $customer, $metrikaClientId, $promoContext, $acquisitionContext): Order {
            $order = Order::query()->create([
                'customer_id' => $customer?->id,
                'metrika_client_id' => $metrikaClientId,
                'promo_context' => $promoContext === null ? null : [...$promoContext, 'applied_discount' => $lines->sum(fn (CartLine $line): float => $line->promoDiscount() * $line->quantity)],
                'acquisition_context' => $acquisitionContext ?: null,
                'customer_name' => $contact['name'],
                'customer_phone' => $contact['phone'],
                'customer_email' => $contact['email'],
                'status' => OrderStatus::New,
                'payment_method' => $payment?->label(),
                'delivery_method' => $delivery?->label(),
                'payment_method_code' => $payment,
                'delivery_method_code' => $delivery,
                'shipping_address' => $delivery?->needsAddress() ? $contact['address'] : null,
                'comment' => $contact['comment'],
                'total' => $lines->sum(fn (CartLine $line): float => $line->total()) + ($delivery?->price() ?? 0),
            ]);

            $order->items()->createMany($lines->map(fn (CartLine $line): array => [
                'product_id' => $line->product->id,
                'name' => $line->product->name,
                'price' => $line->unitPrice(),
                'trade_in_discount' => $line->tradeInDiscount(),
                'quantity' => $line->quantity,
                'total' => $line->total(),
            ])->all());

            if (filled(config('services.telegram.bot_token')) && filled(config('services.telegram.chat_id'))) {
                SendOrderToTelegram::dispatch($order->id)->afterCommit();
            }

            return $order;
        });
    }
}
