<?php

namespace Tests\Feature;

use App\Enums\BannerPosition;
use App\Enums\ProductSelection;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\TradeInType;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_cookie_notice_links_to_the_store_privacy_policy(): void
    {
        config(['shop.checkout_agreement_page' => 'store-privacy']);

        $html = $this->get(route('home'))->assertOk()->getContent();
        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $link = $document->querySelector('#uni-notification a');

        $this->assertNotNull($link);
        $this->assertSame(route('page.show', 'store-privacy'), $link->getAttribute('href'));
    }

    public function test_sticky_header_uses_a_native_phone_link_for_call_tracking(): void
    {
        config(['shop.phone' => '+7 (900) 123-45-67']);

        $html = $this->get(route('home'))->assertOk()->getContent();
        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $link = $document->querySelector('#fly-menu a.fly-menu__phone');

        $this->assertNotNull($link);
        $this->assertSame('+7 (900) 123-45-67', trim($link->textContent));
        $this->assertSame('tel:+79001234567', $link->getAttribute('href'));
        $this->assertFalse($link->hasAttribute('data-href'));
    }

    public function test_shows_only_active_banners_with_links(): void
    {
        Banner::query()->create(['position' => BannerPosition::HomeSlider, 'image' => 'catalog/banners/trade-in.png', 'url' => '/page/trade-in']);
        Banner::query()->create(['position' => BannerPosition::HomeSlider, 'image' => 'catalog/banners/old.png', 'is_active' => false]);
        Banner::query()->create(['position' => BannerPosition::HomeStrip, 'image' => 'catalog/banners/delivery.png']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('catalog/banners/trade-in.png', false)
            ->assertSee('href="'.url('/page/trade-in').'"', false)
            ->assertSee('alt="Условия трейд-ин"', false)
            // Баннер без подписи и без ссылки получает alt по названию магазина.
            ->assertSee('catalog/banners/delivery.png" alt="Старт-Стоп"', false)
            ->assertSee('catalog/banners/delivery.png', false)
            ->assertDontSee('catalog/banners/old.png', false);
    }

    public function test_exchange_banner_uses_the_minimum_active_discount(): void
    {
        Banner::query()->create(['position' => BannerPosition::HomeSlider, 'image' => 'catalog/revslider_media_folder/obmen2.png', 'url' => '/page/trade-in']);
        TradeInType::factory()->create(['amount' => 100, 'is_active' => false]);
        TradeInType::factory()->create(['amount' => 0]);
        $this->get('/')->assertDontSee('trade-offer__amount', false);

        TradeInType::factory()->create(['amount' => 1500]);
        TradeInType::factory()->create(['amount' => 500]);
        $this->get('/')->assertSee('Скидка от 500 ₽')->assertDontSee('obmen2.png', false);
    }

    public function test_first_banner_is_preloaded_and_not_lazy(): void
    {
        Banner::query()->create(['position' => BannerPosition::HomeSlider, 'image' => 'catalog/banners/first.png']);
        Banner::query()->create(['position' => BannerPosition::HomeSlider, 'image' => 'catalog/banners/second.png']);

        $html = $this->get(route('home'))->assertOk()
            ->assertSee('<link rel="preload" as="image" href="'.url('/storage/catalog/banners/first.png').'" fetchpriority="high">', false)
            ->assertDontSee('rel="preload" as="image" href="'.url('/storage/catalog/banners/second.png'), false)
            ->getContent();

        $this->assertMatchesRegularExpression('#first\.png"[^>]*fetchpriority="high"#', $html);
        $this->assertMatchesRegularExpression('#second\.png"[^>]*loading="lazy"#', $html);
    }

    public function test_storefront_loads_only_the_configured_chat_crm_widget(): void
    {
        config(['shop.chat_crm_site_key' => 'test-site']);
        $this->get(route('home'))->assertOk()
            ->assertSee('<script defer src="https://chat.start-stop.su/widget.js" data-site="test-site"></script>', false)
            ->assertDontSee('code.jivo.ru', false)
            ->assertDontSee('fly-block__scrollup', false)
            ->assertDontSee('data-chat-open', false)
            ->assertDontSee('mobile-chat-invitation', false);

        config(['shop.chat_crm_site_key' => '']);
        $this->get(route('home'))->assertOk()
            ->assertDontSee('chat.start-stop.su/widget.js', false)
            ->assertDontSee('code.jivo.ru', false)
            ->assertDontSee('fly-block__scrollup', false);
    }

    public function test_metrika_counter_is_configurable(): void
    {
        config(['shop.metrika_counter_id' => '113811800']);
        $this->get('/')->assertSee('<meta name="metrika-counter" content="113811800" />', false);

        config(['shop.metrika_counter_id' => null]);
        $this->get('/')->assertDontSee('metrika-counter');
    }

    public function test_category_wall_links_subcategories_and_manufacturers(): void
    {
        $batteries = Category::query()->create(['name' => 'Аккумуляторы', 'slug' => 'akkumulyatori', 'home_wall_sort' => 0]);
        $oils = Category::query()->create(['name' => 'Автомасла', 'slug' => 'avtomasla', 'home_wall_sort' => 1]);
        Category::query()->create(['name' => 'Моторное масло', 'slug' => 'motornoe', 'parent_id' => $oils->id, 'show_on_parent_wall' => true]);
        Category::query()->create(['name' => 'Скрытая подкатегория', 'slug' => 'hidden', 'parent_id' => $oils->id]);
        Category::query()->create(['name' => 'Лампы', 'slug' => 'lampy']);

        $titan = Manufacturer::query()->create(['name' => 'TITAN', 'slug' => 'titan']);
        $batteries->wallManufacturers()->attach($titan, ['sort_order' => 0]);

        $response = $this->get(route('home'))->assertOk()->assertSee('Популярные категории');
        $wall = substr($response->getContent(), strpos($response->getContent(), 'category-wall_v2-0'));

        $this->assertStringContainsString('Моторное масло', $wall);
        $this->assertStringContainsString('aria-label="Категория: Аккумуляторы"', $wall);
        $this->assertStringContainsString(e(route('category.show', ['category' => $batteries, 'manufacturer' => [$titan->id]])), $wall);
        $this->assertStringNotContainsString('Скрытая подкатегория', $wall);
        $this->assertStringNotContainsString('>Лампы<', $wall);
    }

    public function test_selections_show_active_products_with_card_details(): void
    {
        $promo = $this->giveTradeIn($this->product('ТЮМЕНЬ ASIA 40 Ah', ['price' => 5400, 'special_price' => 4900, 'is_pickup_only' => true]), 500);
        $archived = $this->product('Архивный АКБ', ['status' => false]);
        DB::table('product_selection')->insert([
            ['selection' => ProductSelection::Promo->value, 'product_id' => $promo->id, 'sort_order' => 0],
            ['selection' => ProductSelection::Promo->value, 'product_id' => $archived->id, 'sort_order' => 1],
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Акции')
            ->assertSee('ТЮМЕНЬ ASIA 40 Ah')
            ->assertDontSee('Архивный АКБ')
            ->assertSee('Ваша скидка: 500 ₽')
            ->assertSee('Трейд-ин 500 ₽')
            ->assertSee('Только самовывоз')
            ->assertSeeInOrder([
                '4 400 ₽', '4 900 ₽',
                'action="'.route('cart.store', $promo).'"',
                'name="trade_in" value="0"', 'Без обмена',
                'name="trade_in" value="1" checked', 'С обменом', 'В корзину',
            ], false);

        $this->assertEquals(4400, $promo->priceFor(true));
    }

    public function test_special_price_is_charged_in_cart(): void
    {
        $product = $this->giveTradeIn($this->product('ТЮМЕНЬ ASIA 40 Ah', ['price' => 5400, 'special_price' => 4900]), 500);

        $this->post(route('cart.store', $product), ['trade_in' => 1]);

        $this->get(route('cart.index'))->assertSee('4 400 ₽');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function product(string $name, array $attributes = []): Product
    {
        return Product::query()->create([
            'name' => $name,
            'slug' => str($name)->slug()->value(),
            'price' => 7000,
            'quantity' => 1,
            'status' => true,
            ...$attributes,
        ]);
    }
}
