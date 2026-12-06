<?php

namespace App\Models;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Jobs\SyncOrderToMetrika;
use App\Jobs\UpdateOrderTelegramMessage;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'customer_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'status',
        'payment_method',
        'delivery_method',
        'payment_method_code',
        'delivery_method_code',
        'total',
        'shipping_address',
        'comment',
        'metrika_client_id',
        'promo_context',
        'acquisition_context',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'payment_method_code' => PaymentMethod::class,
        'delivery_method_code' => DeliveryMethod::class,
        'total' => 'decimal:4',
        'telegram_message_id' => 'integer',
        'promo_context' => 'array',
        'acquisition_context' => 'array',
    ];

    protected static function booted(): void
    {
        static::created(function (Order $order): void {
            if ($order->metrika_client_id && filled(config('services.metrika.oauth_token'))) {
                SyncOrderToMetrika::dispatch($order->id)->afterCommit();
            }
        });

        static::updated(function (Order $order): void {
            if ($order->wasChanged('status') && $order->telegram_message_id !== null) {
                UpdateOrderTelegramMessage::dispatch($order->id)->afterCommit();
            }

            if ($order->wasChanged(['status', 'total']) && $order->metrika_client_id && filled(config('services.metrika.oauth_token'))) {
                SyncOrderToMetrika::dispatch($order->id)->afterCommit();
            }
        });

        static::saving(function (Order $order): void {
            foreach (['payment_method' => PaymentMethod::cases(), 'delivery_method' => DeliveryMethod::cases()] as $field => $methods) {
                $code = $field.'_code';
                if ($order->isDirty($field) && ! $order->isDirty($code)) {
                    $order->{$code} = collect($methods)->first(fn ($method): bool => $method->label() === $order->{$field});
                }
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Заказы, которые видит покупатель: брошенное оформление (unknown) не показываем.
     */
    #[Scope]
    protected function visibleToCustomer(Builder $query): void
    {
        $query->where('status', '!=', OrderStatus::Abandoned);
    }

    /**
     * Для старых заказов без кода сохраняется поиск по исторической подписи.
     */
    #[Scope]
    protected function withDelivery(Builder $query, DeliveryMethod $method): void
    {
        $query->where(function (Builder $query) use ($method): void {
            $query->where('delivery_method_code', $method->value)
                ->orWhere(function (Builder $query) use ($method): void {
                    $query->whereNull('delivery_method_code');
                    $method === DeliveryMethod::Pickup
                        ? $query->where('delivery_method', 'like', 'Самовывоз%')
                        : $query->where('delivery_method', 'not like', 'Самовывоз%');
                });
        });
    }

    /**
     * Заказы с этим способом оплаты — по ключевому слову в подписи;
     * «Оплата при доставке» со старого сайта считается наличными.
     */
    #[Scope]
    protected function withPayment(Builder $query, PaymentMethod $method): void
    {
        $query->where(function (Builder $query) use ($method): void {
            $query->where('payment_method_code', $method->value)
                ->orWhere(function (Builder $query) use ($method): void {
                    $query->whereNull('payment_method_code');
                    match ($method) {
                        PaymentMethod::Cash => $query->where(fn (Builder $query): Builder => $query
                            ->where('payment_method', 'like', '%наличн%')
                            ->orWhere('payment_method', 'like', '%при доставке%')),
                        PaymentMethod::Transfer => $query->where('payment_method', 'like', '%перевод%'),
                        PaymentMethod::Card => $query->where('payment_method', 'like', '%картой%'),
                    };
                });
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
