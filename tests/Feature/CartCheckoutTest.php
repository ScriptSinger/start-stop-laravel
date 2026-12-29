<?php

namespace Tests\Feature;

use App\Actions\MergeSocialCustomer;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Product $battery;

    private Product $terminal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->battery = Product::query()->create([
            'name' => 'TITAN 60Ah О.П.',
            'slug' => 'titan-60',
            'price' => 7000,
            'quantity' => 3,
            'status' => true,
        ]);
        $this->giveTradeIn($this->battery, 1000);

        $this->terminal = Product::query()->create([
            'name' => 'Клемма "+"',
            'slug' => 'klemma',
            'price' => 500,
            'quantity' => 2,
            'status' => true,
        ]);
    }

    public function test_add_with_trade_in_shows_discounted_price_and_header_count(): void
    {
        $this->post(route('cart.store', $this->battery), ['quantity' => 2, 'trade_in' => 1])
            ->assertRedirect(route('cart.index'));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('TITAN 60Ah О.П.')
            ->assertSee('6 000 ₽')   // 7000 − 1000 за единицу
            ->assertSee('12 000 ₽')  // × 2
            ->assertSee('name="trade_in" value="1" checked', false);

        $this->get(route('home'))->assertSeeInOrder(['title="Корзина"', '>2</span>'], false);
    }

    public function test_trade_in_cannot_discount_a_product_without_a_trade_in_offer(): void
    {
        $this->post(route('cart.store', $this->terminal), ['quantity' => 2, 'trade_in' => 1]);

        $this->get(route('cart.index'))
            ->assertSee('1 000 ₽')
            ->assertDontSee('name="trade_in" value="1" checked', false);

        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])->assertRedirect(route('checkout.success'));
        $order = Order::query()->with('items')->sole();
        $this->assertEquals(1000, $order->total);
        $this->assertNull($order->items->sole()->trade_in_discount);
    }

    public function test_checkout_form_is_prefilled_for_a_signed_in_customer(): void
    {
        $customer = Customer::factory()->create(['name' => 'Иван Петров Сергеевич', 'phone' => '+7 (987) 000-11-22', 'email' => 'ivan@example.com']);
        $this->post(route('cart.store', $this->battery), ['quantity' => 1]);

        $this->actingAs($customer)->get(route('cart.index'))
            ->assertSee('name="name" value="Иван"', false)
            ->assertSee('name="lastname" value="Петров Сергеевич"', false)
            ->assertSee('name="phone" value="+7 (987) 000-11-22"', false)
            ->assertSee('name="email" value="ivan@example.com"', false);
    }

    public function test_checkout_form_stays_empty_for_a_guest_and_keeps_what_was_typed(): void
    {
        $this->post(route('cart.store', $this->battery), ['quantity' => 1]);

        $this->get(route('cart.index'))
            ->assertSee('name="name" value=""', false)
            ->assertSee('name="phone" value=""', false);

        // После ошибки валидации остаётся введённое, а не данные профиля.
        $customer = Customer::factory()->create(['name' => 'Иван Петров']);
        $this->actingAs($customer)->withSession(['_old_input' => ['name' => 'Пётр']])->get(route('cart.index'))
            ->assertSee('name="name" value="Пётр"', false);
    }

    public function test_ajax_add_returns_mini_cart_for_modal(): void
    {
        $this->postJson(route('cart.store', $this->battery), ['quantity' => 2])
            ->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('products', [$this->battery->id])
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'TITAN 60Ah О.П.') && str_contains($html, 'Перейти к оформлению заказа'));

        $this->deleteJson(route('cart.destroy', $this->battery))
            ->assertOk()
            ->assertJsonPath('count', 0)
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'Ваша корзина пуста!'));
    }

    public function test_checkout_cart_response_includes_updated_rows_and_totals(): void
    {
        $this->postJson(route('cart.store', $this->battery))
            ->assertJsonMissingPath('checkout');

        $this->patchJson(route('cart.update', [$this->battery, 'checkout' => 1]), ['quantity' => 2, 'trade_in' => 1])
            ->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('checkout.total', '12 000 ₽')
            ->assertJsonPath('checkout.rows', fn (string $rows): bool => str_contains($rows, 'TITAN 60Ah О.П.'));

        $this->deleteJson(route('cart.destroy', [$this->battery, 'checkout' => 1]))
            ->assertOk()
            ->assertJsonPath('count', 0)
            ->assertJsonPath('checkout.rows', '');
    }

    public function test_checkout_sync_reports_price_availability_and_pickup_changes(): void
    {
        $this->postJson(route('cart.store', $this->battery));
        $this->postJson(route('cart.store', $this->terminal));
        $this->battery->update(['price' => 7200, 'is_pickup_only' => true]);
        $this->terminal->update(['status' => false]);

        $state = route('cart.state', ['checkout' => 1]);
        $this->getJson($state)
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('checkout.total', '7 200 ₽')
            ->assertJsonPath('checkout.pickupOnly', true)
            ->assertJsonPath('checkout.priceChanged', true)
            ->assertJsonPath('checkout.unavailableCount', 1);
        $this->getJson($state)
            ->assertJsonPath('checkout.priceChanged', false)
            ->assertJsonPath('checkout.unavailableCount', 0);
    }

    public function test_cart_state_returns_current_contents_without_caching(): void
    {
        $this->post(route('cart.store', $this->battery), ['quantity' => 2]);

        $this->getJson(route('cart.state'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('count', 2)
            ->assertJsonPath('products', [$this->battery->id]);
    }

    public function test_authenticated_cart_survives_a_new_session_and_is_private(): void
    {
        $customer = Customer::factory()->create();
        $other = Customer::factory()->create();

        $this->actingAs($customer)->post(route('cart.store', $this->battery), ['quantity' => 2]);
        $this->flushSession();
        $this->actingAs($other)->getJson(route('cart.state'))->assertJsonPath('count', 0);
        $this->flushSession();
        $this->actingAs($customer)->getJson(route('cart.state'))->assertJsonPath('count', 2);
    }

    public function test_guest_cart_is_merged_once_when_customer_signs_in(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($customer)->post(route('cart.store', $this->battery), ['quantity' => 2]);
        $this->flushSession();
        auth('web')->logout();
        $this->post(route('cart.store', $this->battery), ['quantity' => 3, 'trade_in' => 1]);
        $this->actingAs($customer)->getJson(route('cart.state'))->assertJsonPath('count', 5);
        $this->getJson(route('cart.state'))->assertJsonPath('count', 5);
        $this->get(route('cart.index'))->assertSee('name="trade_in" value="1" checked', false);
    }

    public function test_replayed_guest_session_does_not_merge_twice(): void
    {
        $customer = Customer::factory()->create();
        $guestSession = [
            'cart_guest_token' => 'same-guest-session',
            'cart' => [$this->battery->id => ['quantity' => 3, 'trade_in' => false]],
        ];

        $this->actingAs($customer)->withSession($guestSession)->getJson(route('cart.state'))->assertJsonPath('count', 3);
        $this->withSession($guestSession)->getJson(route('cart.state'))->assertJsonPath('count', 3);
    }

    public function test_guest_merge_caps_quantity_at_the_cart_limit(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($customer)->post(route('cart.store', $this->battery), ['quantity' => 70]);
        $this->flushSession();
        auth('web')->logout();
        $this->post(route('cart.store', $this->battery), ['quantity' => 70]);
        $this->actingAs($customer)->getJson(route('cart.state'))->assertJsonPath('count', 99);
    }

    public function test_password_login_merges_guest_cart_with_account_cart(): void
    {
        $customer = Customer::factory()->create(['email' => 'cart-login@example.com', 'password' => 'password']);
        $this->actingAs($customer)->post(route('cart.store', $this->battery), ['quantity' => 2]);
        $this->post(route('logout'))->assertRedirect();
        $this->post(route('cart.store', $this->battery), ['quantity' => 3, 'trade_in' => 1]);

        $this->post(route('login'), ['email' => 'cart-login@example.com', 'password' => 'password'])->assertRedirect();
        $this->getJson(route('cart.state'))->assertJsonPath('count', 5);
        $this->get(route('cart.index'))->assertSee('name="trade_in" value="1" checked', false);
    }

    public function test_checkout_clears_only_the_authenticated_customers_cart(): void
    {
        $first = Customer::factory()->create();
        $second = Customer::factory()->create();
        $this->actingAs($first)->post(route('cart.store', $this->battery));
        $this->flushSession();
        $this->actingAs($second)->post(route('cart.store', $this->terminal));
        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])->assertRedirect(route('checkout.success'));
        $this->getJson(route('cart.state'))->assertJsonPath('count', 0);
        $this->flushSession();
        $this->actingAs($first)->getJson(route('cart.state'))->assertJsonPath('count', 1);
    }

    public function test_guest_cart_stays_empty_after_customer_logs_out(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($customer)->post(route('cart.store', $this->battery));
        $this->post(route('logout'))->assertRedirect();
        $this->getJson(route('cart.state'))->assertJsonPath('count', 0);
        $this->actingAs($customer)->getJson(route('cart.state'))->assertJsonPath('count', 1);
    }

    public function test_social_account_merge_preserves_both_customer_carts(): void
    {
        $original = Customer::factory()->create(['email' => 'old-cart@example.com', 'password' => 'password']);
        $social = Customer::factory()->create(['email' => null, 'yandex_id' => 'cart-yandex', 'yandex_email' => 'old-cart@example.com']);
        $this->actingAs($original)->post(route('cart.store', $this->battery), ['quantity' => 2]);
        $this->flushSession();
        $this->actingAs($social)->post(route('cart.store', $this->battery), ['quantity' => 3, 'trade_in' => 1]);

        $merged = app(MergeSocialCustomer::class)->yandex($social, 'password');

        $this->assertNotNull($merged);
        $this->flushSession();
        $this->actingAs($original)->getJson(route('cart.state'))->assertJsonPath('count', 5);
        $this->get(route('cart.index'))->assertSee('name="trade_in" value="1" checked', false);
    }

    public function test_customer_cannot_overwrite_another_devices_newer_cart_line(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($customer)->post(route('cart.store', $this->battery));
        $this->patchJson(route('cart.update', $this->battery), ['quantity' => 2, 'expected_state' => '1:0'])->assertOk();
        $this->flushSession();
        $this->actingAs($customer)->patchJson(route('cart.update', $this->battery), ['quantity' => 3, 'expected_state' => '1:0'])->assertStatus(409);
        $this->getJson(route('cart.state'))->assertJsonPath('count', 2);
    }

    public function test_second_session_cannot_place_an_order_after_first_session_clears_cart(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($customer)->post(route('cart.store', $this->battery));
        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])->assertRedirect(route('checkout.success'));

        $this->flushSession();
        $this->actingAs($customer);
        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])->assertRedirect(route('cart.index'));
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_vk_account_merge_preserves_both_customer_carts(): void
    {
        $original = Customer::factory()->create(['email' => 'old-vk-cart@example.com', 'password' => 'password']);
        $social = Customer::factory()->create(['email' => null, 'vk_id' => 'cart-vk', 'vk_email' => 'old-vk-cart@example.com']);
        $this->actingAs($original)->post(route('cart.store', $this->battery), ['quantity' => 2]);
        $this->flushSession();
        $this->actingAs($social)->post(route('cart.store', $this->terminal));

        $this->assertNotNull(app(MergeSocialCustomer::class)->vk($social, 'password'));
        $this->flushSession();
        $this->actingAs($original)->getJson(route('cart.state'))->assertJsonPath('count', 3);
    }

    public function test_stale_cart_line_cannot_overwrite_or_remove_a_newer_change(): void
    {
        $this->post(route('cart.store', $this->battery));
        $this->patchJson(route('cart.update', $this->battery), ['quantity' => 2, 'expected_state' => '1:0'])->assertOk();

        $this->patchJson(route('cart.update', $this->battery), ['quantity' => 3, 'expected_state' => '1:0'])->assertStatus(409);
        $this->deleteJson(route('cart.destroy', $this->battery), ['expected_state' => '1:0'])->assertStatus(409);
        $this->getJson(route('cart.state'))->assertJsonPath('count', 2);
        $this->deleteJson(route('cart.destroy', $this->battery), ['expected_state' => '2:0'])->assertOk();
        $this->getJson(route('cart.state'))->assertJsonPath('count', 0);
    }

    public function test_header_contains_mini_cart(): void
    {
        $this->post(route('cart.store', $this->battery));

        $this->get(route('home'))
            ->assertSee('data-products="['.$this->battery->id.']"', false)
            ->assertSeeInOrder(['header-cart__dropdown', 'TITAN 60Ah О.П.', 'Перейти к оформлению заказа'], false);
    }

    public function test_adding_again_sums_quantity_and_clamps_it(): void
    {
        $this->post(route('cart.store', $this->terminal), ['quantity' => 60]);
        $this->post(route('cart.store', $this->terminal), ['quantity' => 60]);

        $this->get(route('cart.index'))->assertSee('value="99"', false);
    }

    public function test_update_and_remove(): void
    {
        $this->post(route('cart.store', $this->battery), ['trade_in' => 1]);

        $this->patch(route('cart.update', $this->battery), ['quantity' => 3])->assertRedirect();
        $this->get(route('cart.index'))
            ->assertSee('value="3"', false)
            ->assertSee('21 000 ₽'); // галочку сняли — без скидки

        $this->patch(route('cart.update', $this->battery), ['quantity' => 'много'])->assertRedirect();
        $this->get(route('cart.index'))->assertSee('value="1"', false);

        $this->patch(route('cart.update', $this->battery), ['quantity' => 0]);
        $this->get(route('cart.index'))->assertSee('Ваша корзина пуста!');

        $this->post(route('cart.store', $this->battery));
        $this->delete(route('cart.destroy', $this->battery));
        $this->get(route('cart.index'))->assertSee('Ваша корзина пуста!');
    }

    public function test_inactive_products_cannot_be_bought(): void
    {
        $this->post(route('cart.store', $this->battery));
        $this->battery->update(['status' => false]);

        $this->get(route('cart.index'))
            ->assertDontSee(route('product.show', $this->battery), false)
            ->assertSeeInOrder(['title="Корзина"', '>0</span>'], false);
        $this->post(route('cart.store', $this->battery))->assertNotFound();
    }

    public function test_checkout_requires_review_if_a_product_becomes_unavailable(): void
    {
        $this->post(route('cart.store', $this->battery));
        $this->post(route('cart.store', $this->terminal));
        $this->battery->update(['status' => false]);

        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('status', 'Некоторые товары больше недоступны. Проверьте состав корзины перед оформлением.');

        $this->assertDatabaseCount('orders', 0);
        $this->get(route('cart.index'))->assertSee('Некоторые товары из корзины больше недоступны');
        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])->assertRedirect(route('checkout.success'));
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_priced_product_without_stock_stays_visible_but_cannot_be_ordered(): void
    {
        $product = $this->battery;
        $this->post(route('cart.store', $product))->assertRedirect();
        $product->update(['quantity' => 0, 'supplier_quantity' => 4]);

        $this->get(route('product.show', $product))->assertOk()->assertSee('7 000 ₽')
            ->assertSee('Уточнить срок поставки')->assertDontSee(route('quick-order.create', $product));
        $this->get(route('search', ['search' => $product->name]))->assertOk()
            ->assertSee($product->name)->assertSee('Уточнить срок поставки');
        $this->post(route('cart.store', $product))->assertNotFound();
        $this->post(route('quick-order.store', $product), ['name' => 'Иван', 'phone' => '+79171234567'])->assertNotFound();
        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])->assertRedirect(route('cart.index'));
        $this->assertDatabaseCount('orders', 0);

        $product->update(['supplier_quantity' => 5]);
        $this->get(route('product.show', $product))->assertOk()->assertSee(route('cart.store', $product));
        $this->post(route('cart.store', $product))->assertRedirect(route('cart.index'));
    }

    public function test_prepayment_is_announced_only_for_supplier_products_and_removed_with_the_last_one(): void
    {
        $this->battery->update(['quantity' => 0, 'supplier_quantity' => 10]);
        $this->terminal->update(['supplier_quantity' => 10]);

        $this->get(route('product.show', $this->battery))->assertOk()
            ->assertSeeTextInOrder(['Заказ по предоплате', 'Менеджер позвонит и согласует с вами условия.', 'Заказать'])
            ->assertDontSeeText('Для товаров «Под заказ» нужна предоплата')
            ->assertDontSeeText('Оплата при получении');
        $this->get(route('product.show', $this->terminal))->assertOk()
            ->assertDontSeeText('Заказ по предоплате')->assertSeeText('Оплата при получении');

        $this->postJson(route('cart.store', $this->terminal))
            ->assertJsonPath('html', fn (string $html): bool => ! str_contains($html, 'предоплата'));
        $this->postJson(route('cart.store', [$this->battery, 'checkout' => 1]))
            ->assertJsonPath('checkout.requiresPrepayment', true)
            ->assertJsonPath('html', fn (string $html): bool => substr_count($html, 'Под заказ · предоплата') === 1)
            ->assertJsonPath('checkout.rows', fn (string $rows): bool => substr_count($rows, 'Под заказ · предоплата') === 1);
        $this->get(route('cart.index'))->assertOk()
            ->assertViewHas('requiresPrepayment', true)
            ->assertSeeTextInOrder(['нужна предоплата', 'Оформить заказ']);

        $this->deleteJson(route('cart.destroy', [$this->battery, 'checkout' => 1]))
            ->assertJsonPath('count', 1)
            ->assertJsonPath('checkout.requiresPrepayment', false)
            ->assertJsonPath('checkout.rows', fn (string $rows): bool => ! str_contains($rows, 'предоплата'));
        $this->get(route('cart.index'))->assertViewHas('requiresPrepayment', false);
    }

    public function test_confirmation_keeps_the_original_supplier_items_when_stock_changes(): void
    {
        $this->battery->update(['quantity' => 0, 'supplier_quantity' => 10]);
        $this->post(route('cart.store', $this->battery));
        $this->post(route('cart.store', $this->terminal));
        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])->assertRedirect(route('checkout.success'));

        $this->battery->update(['quantity' => 1]);
        $this->terminal->update(['quantity' => 0, 'supplier_quantity' => 10]);
        $this->get(route('checkout.success'))->assertOk()
            ->assertSeeText('согласовать сумму и способ предоплаты')
            ->assertSeeTextInOrder([$this->battery->name, 'Под заказ · предоплата', $this->terminal->name]);

        $this->post(route('cart.store', $this->battery));
        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])->assertRedirect(route('checkout.success'));
        $this->get(route('checkout.success'))->assertOk()->assertDontSeeText('предоплат');
    }

    public function test_quick_order_announces_prepayment_before_submit_and_in_confirmation_only_for_supplier_stock(): void
    {
        $this->battery->update(['quantity' => 0, 'supplier_quantity' => 10]);
        $contact = ['name' => 'Иван', 'phone' => '+79171234567'];
        $this->get(route('quick-order.create', $this->battery), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSeeTextInOrder(['нужна предоплата', 'Отправить заказ']);
        $this->postJson(route('quick-order.store', $this->battery), $contact)->assertOk()
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'сумму и способ предоплаты'));
        $this->get(route('checkout.success'))->assertOk()->assertSeeText('Под заказ · предоплата');

        $this->get(route('quick-order.create', $this->terminal))->assertOk()->assertDontSeeText('предоплат');
        $this->postJson(route('quick-order.store', $this->terminal), $contact)->assertOk()
            ->assertJsonPath('message', fn (string $message): bool => ! str_contains($message, 'предоплат'));
        $this->get(route('checkout.success'))->assertOk()->assertDontSeeText('предоплат');
    }

    public function test_zero_display_price_blocks_checkout_and_quick_order_even_for_a_saved_cart_item(): void
    {
        $this->post(route('cart.store', $this->battery));
        $this->battery->update(['special_price' => 0]);

        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('status', 'Некоторые товары больше недоступны. Проверьте состав корзины перед оформлением.');
        $this->post(route('cart.store', $this->battery))->assertNotFound();
        $this->post(route('quick-order.store', $this->battery), ['name' => 'Иван', 'phone' => '+79171234567'])->assertNotFound();
        $this->get(route('cart.index'))->assertOk()->assertSee('Ваша корзина пуста!');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_requires_review_when_the_price_changes(): void
    {
        $this->post(route('cart.store', $this->battery));
        $this->get(route('cart.index'))->assertOk();
        $this->battery->update(['price' => 8000]);

        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('status', 'Цена товара изменилась. Проверьте сумму заказа перед оформлением.');
        $this->assertDatabaseCount('orders', 0);
        $this->get(route('cart.index'))->assertSee('Цена товара изменилась')->assertSee('8 000 ₽');
        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])->assertRedirect(route('checkout.success'));
        $this->assertEquals(8000, Order::query()->sole()->total);
    }

    public function test_checkout_creates_order_with_server_side_prices(): void
    {
        $this->post(route('cart.store', $this->battery), ['quantity' => 2, 'trade_in' => 1]);
        $this->post(route('cart.store', $this->terminal));

        $this->checkout([
            'delivery' => 'city',
            'address' => 'ул. Ленина, 1',
            'payment' => 'transfer',
            'comment' => 'Позвоните после 18:00',
            // Подмена цены в форме ни на что не влияет.
            'price' => 1,
            'total' => 1,
        ])->assertRedirect(route('checkout.success'));

        $order = Order::query()->with('items')->sole();

        $this->assertSame(OrderStatus::New, $order->status);
        $this->assertSame('Иван', $order->customer_name);
        $this->assertSame('Доставка по городу', $order->delivery_method);
        $this->assertSame('Оплата переводом или по QR-коду', $order->payment_method);
        $this->assertSame('ул. Ленина, 1', $order->shipping_address);
        $this->assertSame('Позвоните после 18:00', $order->comment);
        $this->assertEquals(12500, $order->total);

        $battery = $order->items->firstWhere('product_id', $this->battery->id);
        $this->assertEquals(6000, $battery->price);
        $this->assertEquals(1000, $battery->trade_in_discount);
        $this->assertSame(2, $battery->quantity);
        $this->assertNull($order->items->firstWhere('product_id', $this->terminal->id)->trade_in_discount);

        // Корзина очищена, «Спасибо» переживает обновление страницы.
        $this->get(route('cart.index'))->assertSee('Ваша корзина пуста!');
        $this->get(route('checkout.success'))->assertOk()->assertSee("Ваш заказ #{$order->id} сформирован!")->assertDontSee('data-map-route-location="order_success"', false);
        $this->get(route('checkout.success'))->assertOk()->assertSee("Ваш заказ #{$order->id} сформирован!");
    }

    public function test_pickup_order_does_not_store_address(): void
    {
        $this->post(route('cart.store', $this->terminal));

        $this->checkout(['delivery' => 'pickup', 'address' => 'ул. Ленина, 1', 'payment' => 'card'])->assertRedirect(route('checkout.success'));

        $order = Order::query()->sole();
        $this->assertNull($order->shipping_address);
        $this->assertStringStartsWith('Самовывоз', $order->delivery_method);
        $this->assertSame('Банковской картой (только самовывоз)', $order->payment_method);
        $this->get(route('checkout.success'))->assertOk()->assertSee('data-map-route-location="order_success"', false);
    }

    public function test_checkout_is_on_cart_page_and_needs_agreement(): void
    {
        $this->post(route('cart.store', $this->terminal));

        $this->get(route('checkout.create'))->assertRedirect(route('cart.index'));
        $this->get(route('cart.index'))
            ->assertSeeInOrder(['Контактные данные', 'Способ получения', 'Способы оплаты', 'Ваш заказ', 'Оформить заказ'])
            ->assertSee(route('page.show', 'privacy'), false);

        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash', 'agree' => null])
            ->assertSessionHasErrors(['agree' => 'Подтвердите согласие с политикой безопасности.']);

        $this->checkout(['lastname' => 'Петров', 'delivery' => 'pickup', 'payment' => 'cash'])
            ->assertRedirect(route('checkout.success'));
        $this->assertSame('Иван Петров', Order::query()->sole()->customer_name);
    }

    public function test_validation_rules(): void
    {
        $this->post(route('cart.store', $this->terminal));

        $this->checkout(['name' => '', 'phone' => '123', 'delivery' => 'city', 'payment' => 'card'])
            ->assertSessionHasErrors([
                'name' => 'Укажите имя.',
                'phone' => 'Проверьте номер телефона: нужно 10–11 цифр.',
                'address' => 'Укажите адрес доставки.',
                'payment' => 'Оплата картой доступна только при самовывозе.',
            ]);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_pickup_only_product_forbids_delivery(): void
    {
        $this->terminal->update(['is_pickup_only' => true]);
        $this->post(route('cart.store', $this->terminal));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('data-pickup-only="1"', false)
            ->assertSee('x-show="!pickupOnly"', false);

        $this->checkout(['delivery' => 'city', 'address' => 'ул. Ленина, 1', 'payment' => 'cash'])
            ->assertSessionHasErrors(['delivery' => 'В корзине есть товар, который можно забрать только самовывозом.']);
    }

    public function test_empty_cart_and_success_without_order_redirect(): void
    {
        $this->get(route('checkout.create'))->assertRedirect(route('cart.index'));
        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash'])->assertRedirect(route('cart.index'));
        $this->get(route('checkout.success'))->assertRedirect(route('home'));
    }

    public function test_admin_sees_delivery_comment_and_trade_in(): void
    {
        $this->post(route('cart.store', $this->battery), ['trade_in' => 1]);
        $this->checkout(['delivery' => 'pickup', 'payment' => 'cash', 'comment' => 'Нужен чек']);
        $order = Order::query()->sole();

        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'admin@example.com',
            'name' => 'Admin',
            'password' => bcrypt('secret'),
        ]), 'moonshine');

        $this->get("/admin/resource/order-resource/order-detail-page/{$order->id}")
            ->assertOk()
            ->assertSee('Новый')
            ->assertSee('Самовывоз')
            ->assertSee('Нужен чек')
            ->assertSee('Скидка за обмен АКБ')
            ->assertSee('1 000 ₽');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function checkout(array $data): TestResponse
    {
        return $this->post(route('checkout.store'), [
            'name' => 'Иван',
            'phone' => '+7 (987) 000-00-00',
            'agree' => 1,
            ...$data,
        ]);
    }
}
