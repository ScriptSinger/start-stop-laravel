<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class SeoMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_has_shop_title_description_and_open_graph(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<title>Магазин аккумуляторов в Уфе | Старт-Стоп</title>', false)
            ->assertSee('<meta name="description" content="Магазин аккумуляторов «Старт-Стоп» в Уфе, бульвар Тухвата Янаби, 36.', false)
            ->assertSee('href="'.route('category.show', 'akkumulyatori').'">каталоге автомобильных аккумуляторов</a>', false)
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
            ->assertSee('<meta property="og:title" content="Магазин аккумуляторов в Уфе | Старт-Стоп">', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:url" content="'.route('home').'">', false)
            ->assertSee('<meta property="og:site_name" content="Старт-Стоп">', false)
            ->assertSee('<meta property="og:image" content="'.url('/storage/'.config('shop.logo')).'">', false)
            ->assertSee('<meta name="theme-color" content="#c82a00" />', false)
            ->assertDontSee('name="robots"', false);
    }

    public function test_battery_catalogue_and_trade_in_get_distinct_local_metadata(): void
    {
        $category = $this->categoryWithProducts(1);
        $category->update([
            'heading' => 'Автомобильные аккумуляторы',
            'meta_title' => 'Аккумуляторы в Уфе | Старт-Стоп',
            'meta_description' => 'Аккумуляторы в Уфе. Широкий ассортимент. Выгодные цены. Гарантия качества. Удобный поиск и подбор по параметрам. Профессиональная помощь в выборе.',
        ]);
        Page::query()->create([
            'title' => 'Трейд-ин', 'slug' => 'trade-in', 'status' => true,
            'heading' => 'Скидка при сдаче старого аккумулятора',
            'meta_title' => 'Старт-Стоп | Скидка на новый аккумулятор',
        ]);
        $migration = require database_path('migrations/2026_12_25_171010_update_local_seo_for_batteries_and_trade_in.php');
        $migration->up();

        $this->get(route('category.show', $category))
            ->assertSee('<title>Купить автомобильный аккумулятор в Уфе — цены | Старт-Стоп</title>', false)
            ->assertSee('<h1>Автомобильные аккумуляторы в Уфе</h1>', false)
            ->assertSee('<meta name="description" content="Сравните цены и наличие автомобильных аккумуляторов в Уфе.', false)
            ->assertSee('href="'.route('car-landing.index').'">Подобрать по автомобилю</a>', false);

        $this->get(route('page.show', 'trade-in'))
            ->assertSee('<title>Обмен старого аккумулятора на новый в Уфе | Старт-Стоп</title>', false)
            ->assertSee('<h1>Обмен старого аккумулятора на новый в Уфе</h1>', false)
            ->assertSee('<meta name="description" content="Сдайте старый аккумулятор', false)
            ->assertSee('href="'.route('category.show', $category).'">новый аккумулятор</a>', false);
    }

    public function test_seo_update_and_rollback_preserve_editor_changes(): void
    {
        $category = $this->categoryWithProducts(1);
        $category->update(['heading' => 'Заголовок магазина', 'meta_title' => 'Аккумуляторы в Уфе | Старт-Стоп']);
        $migration = require database_path('migrations/2026_12_25_171010_update_local_seo_for_batteries_and_trade_in.php');
        $migration->up();
        $this->assertSame('Заголовок магазина', $category->refresh()->heading);

        $category->update(['heading' => 'Правка после обновления']);
        $migration->down();

        $this->assertSame('Правка после обновления', $category->refresh()->heading);
        $this->assertSame('Аккумуляторы в Уфе | Старт-Стоп', $category->meta_title);
    }

    public function test_page_uses_own_seo_fields(): void
    {
        Page::query()->create([
            'title' => 'Доставка и оплата',
            'slug' => 'dostavka-i-oplata',
            'heading' => 'Доставка аккумуляторов в Уфе',
            'meta_title' => 'Старт-Стоп | Доставка и оплата',
            'meta_description' => 'Доставка аккумуляторов в Уфе.',
            'status' => true,
        ]);

        $this->get(route('page.show', 'dostavka-i-oplata'))
            ->assertOk()
            ->assertSee('<title>Старт-Стоп | Доставка и оплата</title>', false)
            ->assertSee('<meta name="description" content="Доставка аккумуляторов в Уфе.">', false)
            ->assertSee('<h1>Доставка аккумуляторов в Уфе</h1>', false);
    }

    public function test_page_without_seo_fields_falls_back_to_title(): void
    {
        Page::query()->create(['title' => 'О нас', 'slug' => 'about_us', 'status' => true]);

        $this->get(route('page.show', 'about_us'))
            ->assertOk()
            ->assertSee('<title>О нас — Старт-Стоп</title>', false)
            ->assertSee('<h1>О нас</h1>', false)
            // Страница без текста и без своего описания: название и магазин, а не пусто.
            ->assertSee('<meta name="description" content="О нас — магазин «Старт-Стоп» в Уфе.">', false);
    }

    public function test_filtered_category_is_canonicalized_to_category(): void
    {
        $category = $this->categoryWithProducts(49);

        $this->get(route('category.show', [$category, 'available' => 1, 'sort' => 'price_asc', 'limit' => 24]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('category.show', $category).'">', false)
            ->assertSee('<link rel="next" href="'.route('category.show', [$category, 'page' => 2]).'">', false)
            ->assertDontSee('rel="prev"', false);
    }

    public function test_category_pagination_pages_are_own_canonicals(): void
    {
        $category = $this->categoryWithProducts(49);

        $this->get(route('category.show', [$category, 'page' => 2, 'limit' => 24, 'sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeText('В наличии от 1 000 ₽ без обмена')
            ->assertDontSeeText('В наличии — 49')
            ->assertDontSee('>Подобрать по автомобилю</a>', false)
            ->assertSee('<link rel="canonical" href="'.route('category.show', [$category, 'page' => 2]).'">', false)
            ->assertSee('<link rel="prev" href="'.route('category.show', $category).'">', false)
            ->assertSee('<link rel="next" href="'.route('category.show', [$category, 'page' => 3]).'">', false);
    }

    public function test_service_pages_are_noindex(): void
    {
        foreach ([route('cart.index'), route('search', ['search' => 'zubr']), route('compare.index'), route('wishlist.index'), route('login'), route('register')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<meta name="robots" content="noindex, follow">', false);
        }
    }

    public function test_contact_page_has_heading(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('<title>Связаться с нами — Старт-Стоп</title>', false)
            ->assertSee('<h1>Связаться с нами</h1>', false);
    }

    public function test_missing_page_shows_themed_not_found(): void
    {
        $this->get('/page/net-takoy')
            ->assertNotFound()
            ->assertSee('<title>Страница не найдена — Старт-Стоп</title>', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('Запрашиваемая страница не найдена!')
            ->assertSee('id="logo"', false);
    }

    public function test_server_error_shows_page_without_database_partials(): void
    {
        Route::get('/_boom', fn () => throw new RuntimeException('boom'));
        config(['app.debug' => false]);

        $this->get('/_boom')
            ->assertInternalServerError()
            ->assertSee('На сайте что-то пошло не так.')
            ->assertSee(config('shop.phone'));
    }

    private function categoryWithProducts(int $count): Category
    {
        $category = Category::query()->create(['name' => 'Аккумуляторы', 'slug' => 'akkumulyatori']);

        foreach (range(1, $count) as $number) {
            $category->products()->attach(Product::query()->create([
                'name' => "АКБ {$number}",
                'slug' => "akb-{$number}",
                'price' => 1000 * $number,
                'quantity' => 1,
                'status' => true,
            ]));
        }

        return $category;
    }
}
