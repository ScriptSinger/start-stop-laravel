<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomerRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\PromoCode;
use App\Support\Price;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;
use Tests\TestCase;

class StorefrontPromoTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_enter_an_active_promo_in_cart(): void
    {
        $this->post(route('cart.promo'), ['promo' => ' искра '])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('storefront_promo', 'ИСКРА');
        $this->post(route('cart.promo'), ['promo' => 'НЕВЕРНЫЙ'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('promo')
            ->assertSessionHas('storefront_promo', 'ИСКРА');
        PromoCode::query()->where('code', 'ИСКРА')->update(['enabled' => false]);
        $this->post(route('cart.promo'), ['promo' => 'ИСКРА'])->assertSessionHasErrors('promo');
    }

    public function test_customer_can_remove_a_promo(): void
    {
        $this->get(route('contact', ['promo' => 'ИСКРА', 'utm_source' => 'yandex']));
        $this->postJson(route('cart.promo.remove'))
            ->assertOk()
            ->assertSessionMissing('storefront_promo')
            ->assertSessionHas('acquisition_context.utm_source', 'yandex');
        $this->get(route('contact'))->assertDontSee('Ваш промокод');
        $this->postJson(route('callback.store'), ['name' => 'Иван', 'phone' => '89870000000'])->assertOk();
        $this->assertSame('yandex', CustomerRequest::query()->sole()->acquisition_context['utm_source']);
        $this->assertNull(CustomerRequest::query()->sole()->promo_context);
        $product = Product::query()->create(['name' => 'АКБ', 'slug' => 'battery', 'price' => 7000, 'quantity' => 1, 'status' => true]);
        $this->postJson(route('quick-order.store', $product), ['name' => 'Иван', 'phone' => '89870000000'])->assertOk();
        $this->assertSame('yandex', Order::query()->sole()->acquisition_context['utm_source']);
        $this->assertNull(Order::query()->sole()->promo_context);
    }

    public function test_only_recognised_links_show_a_reminder_and_the_latest_valid_code_persists(): void
    {
        $url = route('contact');
        $this->get($url)->assertOk()->assertDontSee('Ваш промокод');
        $this->get($url.'?promo[]=oops')->assertOk()->assertDontSee('Ваш промокод');
        $this->get($url.'?'.http_build_query(['promo' => ' искра ']))->assertSeeText('ИСКРА');
        $this->get('/')->assertDontSee('Ваш промокод');
        $this->get($url.'?promo=wrong')->assertSeeText('ИСКРА');
        PromoCode::factory()->create(['code' => 'НОВЫЙ']);
        $this->get($url.'?'.http_build_query(['promo' => 'НОВЫЙ']))->assertSeeText('НОВЫЙ')->assertDontSeeText('ИСКРА');
    }

    public function test_promo_and_tracking_are_snapshotted_in_orders_and_requests(): void
    {
        $product = Product::query()->create(['name' => 'АКБ', 'slug' => 'battery', 'price' => 7000, 'quantity' => 2, 'status' => true]);
        $this->get(route('contact', ['promo' => 'ИСКРА', 'utm_source' => 'yandex', 'utm_content' => 'ad-1']))->assertSeeText('ИСКРА');
        $this->get(route('quick-order.create', $product), ['X-Requested-With' => 'XMLHttpRequest'])->assertSeeText('ИСКРА');
        $this->postJson(route('quick-order.store', $product), ['name' => 'Иван', 'phone' => '89870000000'])->assertOk();
        $this->postJson(route('callback.store'), ['name' => 'Иван', 'phone' => '89870000000'])->assertOk();
        $context = Order::query()->sole()->promo_context;
        $this->assertSame('ИСКРА', $context['code']);
        $this->assertEquals(300, $context['discount']);
        $this->assertSame('ad-1', $context['tracking']['utm_content']);
        $this->assertSame(array_diff_key($context, ['applied_discount' => true]), CustomerRequest::query()->sole()->promo_context);
        PromoCode::query()->where('code', 'ИСКРА')->update(['discount' => 100, 'enabled' => false]);
        $this->get(route('contact'))->assertDontSee('Ваш промокод');
        $this->assertEquals(300, Order::query()->sole()->promo_context['discount']);
    }

    public function test_promo_discount_applies_per_battery_and_is_saved_in_quick_order(): void
    {
        $category = Category::query()->create(['name' => 'Аккумуляторы', 'slug' => 'akkumulyatori', 'status' => true, 'promo_eligible' => true]);
        $product = $this->giveTradeIn(Product::query()->create(['name' => 'АКБ', 'slug' => 'battery', 'price' => 8300, 'quantity' => 3, 'status' => true]), 1500);
        $product->categories()->attach($category);
        $this->get(route('contact', ['promo' => 'ИСКРА']));
        $this->postJson(route('quick-order.store', $product), ['name' => 'Иван', 'phone' => '89870000000', 'quantity' => 2, 'trade_in' => 1])->assertOk();
        $order = Order::query()->with('items')->sole();
        $this->assertEquals(13000, $order->total);
        $this->assertEquals(600, $order->promo_context['applied_discount']);
        $this->assertEquals(6500, $order->items->sole()->price);
        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'admin@example.com',
            'name' => 'Admin',
            'password' => bcrypt('secret'),
        ]), 'moonshine');
        $this->get("/admin/resource/order-resource/order-detail-page/{$order->id}")
            ->assertOk()
            ->assertSeeText('300 ₽ за аккумулятор')
            ->assertSeeText('Общая скидка по промокоду')
            ->assertSeeText('600');
    }

    public function test_cart_discount_applies_per_battery_but_not_to_other_products(): void
    {
        $category = Category::query()->create(['name' => 'Аккумуляторы', 'slug' => 'akkumulyatori', 'status' => true, 'promo_eligible' => true]);
        $battery = $this->giveTradeIn(Product::query()->create(['name' => 'АКБ', 'slug' => 'battery', 'price' => 8300, 'quantity' => 4, 'status' => true]), 1500);
        $battery->categories()->attach($category);
        $category->update(['slug' => 'new-battery-address']);
        $child = Category::query()->create(['name' => 'Подраздел', 'slug' => 'battery-subcategory', 'status' => true, 'parent_id' => $category->id]);
        $secondBattery = Product::query()->create(['name' => 'Вторая АКБ', 'slug' => 'battery-two', 'price' => 5000, 'quantity' => 2, 'status' => true]);
        $secondBattery->categories()->attach($child);
        $other = Product::query()->create(['name' => 'Клемма', 'slug' => 'terminal', 'price' => 500, 'quantity' => 4, 'status' => true]);
        $this->post(route('cart.store', $battery), ['quantity' => 2, 'trade_in' => 1]);
        $this->post(route('cart.store', $secondBattery), ['quantity' => 1]);
        $this->post(route('cart.store', $other), ['quantity' => 1]);
        $this->post(route('cart.promo'), ['promo' => 'ИСКРА']);
        $this->get(route('cart.state', ['checkout' => 1]))
            ->assertJsonPath('checkout.total', Price::format(18200))
            ->assertJsonPath('checkout.savings', Price::format(3900))
            ->assertJsonPath('checkout.hasSavings', true);
        $this->post(route('cart.promo.remove'));
        $this->get(route('cart.state', ['checkout' => 1]))
            ->assertJsonPath('checkout.total', Price::format(19100))
            ->assertJsonPath('checkout.savings', Price::format(3000));
    }

    public function test_checkout_requires_review_when_promo_conditions_change(): void
    {
        $category = Category::query()->create(['name' => 'Аккумуляторы', 'slug' => 'akkumulyatori', 'status' => true, 'promo_eligible' => true]);
        $battery = Product::query()->create(['name' => 'АКБ', 'slug' => 'battery', 'price' => 8300, 'quantity' => 3, 'status' => true]);
        $battery->categories()->attach($category);
        $this->post(route('cart.store', $battery), ['quantity' => 1]);
        $this->post(route('cart.promo'), ['promo' => 'ИСКРА']);
        $html = $this->get(route('cart.index'))->assertOk()->getContent();
        preg_match('/name="promo_snapshot" value="([^"]+)"/', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $payload = ['name' => 'Иван', 'phone' => '89870000000', 'agree' => 1, 'delivery' => 'pickup', 'payment' => 'cash', 'promo_snapshot' => $matches[1]];

        PromoCode::query()->where('code', 'ИСКРА')->update(['discount' => 100]);
        $this->post(route('checkout.store'), $payload)
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('status', 'Условия промокода изменились. Проверьте сумму заказа перед оформлением.');
        $this->assertSame(0, Order::query()->count());

        $html = $this->get(route('cart.index'))->assertOk()->getContent();
        preg_match('/name="promo_snapshot" value="([^"]+)"/', $html, $matches);
        $payload['promo_snapshot'] = $matches[1];
        PromoCode::query()->where('code', 'ИСКРА')->update(['enabled' => false]);
        $this->post(route('checkout.store'), $payload)
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('status', 'Условия промокода изменились. Проверьте сумму заказа перед оформлением.');
        $this->assertSame(0, Order::query()->count());

        $html = $this->get(route('cart.index'))->assertOk()->getContent();
        preg_match('/name="promo_snapshot" value="([^"]+)"/', $html, $matches);
        $payload['promo_snapshot'] = $matches[1];
        $this->post(route('checkout.store'), $payload)->assertRedirect(route('checkout.success'));
        $this->assertEquals(8300, Order::query()->sole()->total);
    }

    public function test_admin_can_pause_promo_from_list(): void
    {
        $promo = PromoCode::query()->where('code', 'ИСКРА')->firstOrFail();
        $this->get(route('contact', ['promo' => 'ИСКРА']))->assertSeeText('ИСКРА');
        $admin = MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'admin@example.com',
            'name' => 'Admin',
            'password' => bcrypt('secret'),
        ]);
        $this->actingAs($admin, 'moonshine')
            ->put("/admin/update-field/column/promo-code-resource/{$promo->id}", ['field' => 'enabled', 'value' => 0])
            ->assertSuccessful();
        $this->assertFalse($promo->fresh()->enabled);
        $this->get('/admin/resource/promo-code-resource/promo-code-index-page')
            ->assertOk()
            ->assertSeeText('Ссылка для рекламы')
            ->assertSeeText('ИСКРА — На паузе');
        $this->get('/admin/component/promo-code-index-page/promo-code-resource?'.http_build_query(['_component_name' => 'index-table-promo-code-resource']))
            ->assertOk()
            ->assertSeeText('На паузе')
            ->assertSee('update-field/column/promo-code-resource', false);
        $this->get(route('contact'))->assertDontSee('Ваш промокод');
    }

    public function test_admin_can_create_and_update_promo_without_changing_code_or_channel(): void
    {
        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'admin@example.com',
            'name' => 'Admin',
            'password' => bcrypt('secret'),
        ]), 'moonshine');
        $resource = '/admin/resource/promo-code-resource';
        $payload = ['code' => 'ТЕСТ', 'channel' => 'Сайт', 'discount' => 200, 'starts_at' => null, 'ends_at' => '2027-01-31', 'enabled' => 1];
        $this->post($resource.'/crud', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $promo = PromoCode::query()->where('code', 'ТЕСТ')->firstOrFail();
        $this->get($resource."/promo-code-form-page/{$promo->id}")
            ->assertOk()
            ->assertSee('readonly', false);
        $this->put($resource."/crud/{$promo->id}", [...$payload, 'discount' => 250])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(250, $promo->fresh()->discount);
        $this->put($resource."/crud/{$promo->id}", [...$payload, 'code' => 'ДРУГОЙ', 'channel' => 'Другое'])
            ->assertSessionHasErrors(['code', 'channel'], errorBag: 'promo-code-resource');
        $this->assertSame('ТЕСТ', $promo->fresh()->code);
        $this->assertSame('Сайт', $promo->fresh()->channel);
        $this->post($resource.'/crud', [...$payload, 'code' => 'ТЕСТ'])
            ->assertSessionHasErrors('code', errorBag: 'promo-code-resource');
        $this->post($resource.'/crud', [...$payload, 'code' => 'СРОК', 'starts_at' => '2027-02-01'])
            ->assertSessionHasErrors('ends_at', errorBag: 'promo-code-resource');
    }

    public function test_map_campaign_is_limited_to_its_local_dates_even_for_returning_visitors(): void
    {
        $url = route('contact', ['promo' => 'КАРТА']);
        PromoCode::factory()->create(['code' => 'КАРТА', 'starts_at' => '2026-12-07', 'ends_at' => '2026-12-31']);
        $this->travelTo(Carbon::parse('2026-12-06 23:59:59', 'Asia/Yekaterinburg'));
        $this->get($url)->assertDontSee('Ваш промокод');
        $this->travel(1)->second();
        $this->get($url)->assertSeeText('КАРТА');
        $this->travelTo(Carbon::parse('2026-12-31 23:59:59', 'Asia/Yekaterinburg'));
        $this->get(route('contact'))->assertSeeText('КАРТА');
        $this->travel(1)->second();
        $this->get(route('contact'))->assertDontSee('Ваш промокод');
    }
}
