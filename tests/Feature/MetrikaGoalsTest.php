<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetrikaGoalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_addition_reports_the_discounted_price_and_is_not_replayed_by_updates(): void
    {
        $product = Product::query()->create(['name' => 'АКБ', 'slug' => 'akb', 'price' => 7000, 'quantity' => 3, 'status' => true]);
        $this->giveTradeIn($product, 1000);
        $this->postJson(route('cart.store', $product), ['trade_in' => 1, 'quantity' => 2])
            ->assertOk()->assertJsonPath('added.price', 6000)->assertJsonPath('added.quantity', 2);
        $this->patchJson(route('cart.update', $product), ['quantity' => 2, 'trade_in' => 0])
            ->assertOk()->assertJsonMissingPath('added');
        $this->deleteJson(route('cart.destroy', $product))->assertOk()->assertJsonMissingPath('added');
    }

    public function test_product_view_and_cart_addition_use_the_same_product_and_only_the_added_quantity(): void
    {
        $product = Product::query()->create(['name' => 'АКБ "Старт" & Ко', 'slug' => 'start', 'price' => 7000, 'special_price' => 6000, 'quantity' => 100, 'status' => true]);
        $item = ['id' => (string) $product->id, 'name' => $product->name, 'price' => 6000];

        $html = $this->get(route('product.show', $product))->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('/data-metrika-product="([^"]+)"/', $html, $matches));
        $this->assertSame($item, json_decode(html_entity_decode($matches[1][0]), true, flags: JSON_THROW_ON_ERROR));

        $this->postJson(route('cart.store', $product), ['quantity' => 98])->assertOk()
            ->assertJsonPath('added', $item + ['quantity' => 98]);
        $this->postJson(route('cart.store', $product), ['quantity' => 3])->assertOk()
            ->assertJsonPath('added', $item + ['quantity' => 1]);
        $this->postJson(route('cart.store', $product))->assertOk()->assertJsonMissingPath('added');
        $this->getJson(route('cart.state'))->assertOk()->assertJsonMissingPath('added');
    }

    public function test_order_success_page_hands_the_order_to_metrika_once_per_order(): void
    {
        $product = Product::query()->create(['name' => 'TITAN 60Ah О.П.', 'slug' => 'titan-60', 'price' => 7000, 'quantity' => 3, 'status' => true]);

        $this->post(route('cart.store', $product), ['quantity' => 2]);
        $this->post(route('checkout.store'), ['name' => 'Иван', 'phone' => '+7 (987) 000-00-00', 'agree' => 1, 'delivery' => 'pickup', 'payment' => 'cash'])
            ->assertRedirect(route('checkout.success'));

        $order = Order::query()->sole();

        $html = $this->get(route('checkout.success'))->assertOk()->getContent();

        preg_match('/data-metrika-purchase="([^"]*)"/', $html, $matches);
        $purchase = json_decode(html_entity_decode($matches[1]), true);

        $this->assertSame($order->id, $purchase['id']);
        $this->assertEquals(14000, $purchase['revenue']);
        $this->assertEquals([['id' => (string) $product->id, 'name' => 'TITAN 60Ah О.П.', 'price' => 7000, 'quantity' => 2]], $purchase['products']);
    }

    public function test_modal_forms_carry_their_metrika_goal(): void
    {
        $product = Product::query()->create(['name' => 'ZUBR 60', 'slug' => 'zubr-60', 'price' => 5000, 'quantity' => 1, 'status' => true]);

        $this->get(route('callback.create'))->assertSee('data-metrika-goal="callback"', false);
        $this->get(route('quick-order.create', $product))->assertSee('data-metrika-goal="quick_order"', false);
        $this->get(route('product-question.create', $product))->assertSee('data-metrika-goal="product_question"', false);
    }

    public function test_successful_non_ajax_forms_report_their_goal_on_the_redirect_only(): void
    {
        config(['shop.metrika_counter_id' => '12345']);
        $product = Product::query()->create(['name' => 'АКБ', 'slug' => 'akb', 'price' => 5000, 'quantity' => 2, 'status' => true]);
        $contact = ['name' => 'Тест', 'phone' => '89870000000', 'comment' => 'Есть в наличии?'];

        foreach ([
            'callback' => route('callback.store'),
            'product_question' => route('product-question.store', $product),
            'quick_order' => route('quick-order.store', $product),
        ] as $goal => $url) {
            $redirect = $this->post($url, $contact)->assertRedirect();
            $this->get($redirect->headers->get('Location'))->assertOk()
                ->assertSee('name="metrika-success" content="'.$goal.'"', false);
            $this->get(route('home'))->assertDontSee('name="metrika-success"', false);
            $this->postJson($url, $contact)->assertOk()->assertSessionMissing('metrika_success');
        }
    }
}
