<?php

namespace Tests\Feature;

use App\Jobs\RebuildSitemap;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\BatteryFitment;
use App\Models\Category;
use App\Models\Product;
use App\Services\BatterySelection;
use App\Services\CarLanding\CarLandingCatalog;
use App\Services\SitemapRebuild;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;
use Tests\TestCase;

class CarLandingTest extends TestCase
{
    use RefreshDatabase;

    private Category $batteries;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.car_landings' => [
            'excluded_brands' => ['Грузовики'],
            'brand_names' => ['ВАЗ (Lada)' => 'Lada'],
            'skip_models' => ['ВАЗ (Lada)' => ['XRAY concept']],
            'popular_brands' => ['lada'],
        ]]);

        $this->batteries = Category::query()->forceCreate(['id' => 1, 'name' => 'Аккумуляторы', 'slug' => 'akkumulyatori']);

        // id характеристик — как в OCFilter (см. shop.battery_fitment.attributes).
        $this->attribute(13, 'Полярность', ['Обратная', 'Прямая', 'Универсальная']);
        $this->attribute(20, 'Ёмкость (Ah)', ['55 - 65 Ah', '66 - 77 Ah']);
        $this->attribute(16, 'Габариты', ['Евро L2 (242 x 175 x 190 мм)', 'Евро L3 (278 x 175 x 190 мм)']);

        // Одна модель записана по-разному и в нескольких поколениях.
        $this->fitment('ВАЗ (Lada) Vesta', null, 'Обратная', '60 Ач, 55 Ач');
        $this->fitment('Vesta', 'ВАЗ (Lada) Vesta I 2015 - 2022', 'Обратная', '60 Ач, 55 Ач');
        $this->fitment('Vesta', 'I 2015 - 2022', 'Обратная', '62 Ач', '246x175x190');
        $this->fitment('Vesta', 'ВАЗ (Lada) Vesta I 2015 - 2022 1.8', 'Обратная', '60 Ач, 55 Ач');
        $this->fitment('Vesta', 'ВАЗ (Lada) Vesta I Рестайлинг 2022 - н.в.', 'Обратная', '62 Ач, 65 Ач');
        $this->fitment('2107', 'ВАЗ (Lada) 2107 1982 - 2012', 'Прямая', '60 Ач');
        // Поколения с разными аккумуляторами — у каждого своя страница.
        $this->fitment('2131 (4x4)', 'ВАЗ (Lada) 2131 (4x4) I Рестайлинг 2019 - 2021', 'Обратная', '60 Ач');
        $this->fitment('ВАЗ (Lada) 2131 (4x4)', 'ВАЗ (Lada) 2131 (4x4) I 1993 - 2019', 'Прямая', '60 Ач');
        $this->fitment('ВАЗ (Lada) XRAY concept', null, 'Обратная', '60 Ач');
        // Под эту машину товаров нет — страницы у неё быть не должно.
        $this->fitment('Largus', 'ВАЗ (Lada) Largus I 2012 - 2021', 'Обратная', '75 Ач', '278x175x190');
        BatteryFitment::query()->create(['brand' => 'Kia', 'model' => 'Rio', 'capacity' => '60 Ач', 'polarity' => 'Обратная']);

        $this->battery('TITAN 60Ah О.П.', ['Обратная', '55 - 65 Ah', 'Евро L2 (242 x 175 x 190 мм)'], price: 7000, quantity: 2);
        $this->battery('ZUBR 62Ah О.П.', ['Обратная', '55 - 65 Ah', 'Евро L2 (242 x 175 x 190 мм)'], price: 5500);
        $this->battery('TITAN 60Ah П.П.', ['Прямая', '55 - 65 Ah', 'Евро L2 (242 x 175 x 190 мм)'], price: 6500, quantity: 1);
    }

    public function test_index_links_only_to_popular_models_with_visible_products(): void
    {
        config(['shop.car_landings.popular_models' => ['kia/rio', 'lada/largus', 'hyundai/creta', 'lada/vesta']]);

        $this->get(route('car-landing.index'))
            ->assertSee('<title>Подбор аккумулятора по марке автомобиля в Уфе | Старт-Стоп</title>', false)
            ->assertSeeInOrder([route('car-landing.model', ['kia', 'rio']), route('car-landing.model', ['lada', 'vesta'])])
            ->assertDontSee(route('car-landing.model', ['lada', 'largus']))
            ->assertDontSee(route('car-landing.model', ['hyundai', 'creta']));
    }

    public function test_index_lists_all_brands_with_pages(): void
    {
        $this->get(route('car-landing.index'))
            ->assertOk()
            ->assertSee('<h1>Аккумуляторы по марке автомобиля</h1>', false)
            ->assertSeeInOrder(['Kia', 'Lada'])
            ->assertSee(route('car-landing.brand', 'kia'))
            ->assertSee(route('car-landing.brand', 'lada'));

        $this->get(route('car-landing.model', ['lada', 'vesta']))
            ->assertSee('<a href="'.route('car-landing.index').'">Подбор АКБ</a>', false);
    }

    public function test_product_specifications_are_available_in_catalog_and_wishlist(): void
    {
        $product = Product::query()->where('name', 'TITAN 60Ah О.П.')->firstOrFail();

        $this->get(route('category.show', $this->batteries))
            ->assertOk()
            ->assertSee('Евро L2 (242 x 175 x 190 мм)');

        $this->post(route('wishlist.store', $product))->assertRedirect();

        $this->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee('Евро L2 (242 x 175 x 190 мм)');
    }

    public function test_technology_remains_highlighted_when_attribute_is_renamed(): void
    {
        $technology = Attribute::query()->forceCreate(['id' => 18, 'name' => 'Тип технологии']);
        $value = $technology->values()->create(['value' => 'AGM']);
        $product = Product::query()->where('name', 'TITAN 60Ah О.П.')->firstOrFail();
        $product->attributeValues()->attach($value);

        $this->get(route('category.show', $this->batteries))
            ->assertOk()
            ->assertSee('product-thumb__attribute-item--technology', false)
            ->assertSee('Тип технологии')
            ->assertSee('AGM');
    }

    public function test_admin_can_hide_and_restore_a_brand_across_the_store_and_sitemap(): void
    {
        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'admin@example.com', 'name' => 'Admin', 'password' => bcrypt('secret'),
        ]), 'moonshine');

        $this->get('/admin/page/car-brand-visibility')->assertOk()->assertSee('Отключённые марки')->assertSee('ВАЗ (Lada)');
        $this->postJson('/admin/method/car-brand-visibility?method=saveBrands', ['brands' => ['ВАЗ (Lada)']])->assertOk();
        $this->assertDatabaseHas('disabled_car_brands', ['name' => 'ВАЗ (Lada)']);
        $this->get('/')->assertOk()->assertDontSee('<span>ВАЗ (Lada)</span>', false);
        $this->get('/admin/page/car-brand-visibility')->assertOk()->assertSee('selected', false);
        $this->postJson('/admin/method/car-brand-visibility?method=saveBrands', ['brands' => ['Несуществующая марка']])->assertJsonValidationErrors('brands.0');
        $this->get(route('car-landing.index'))->assertOk()->assertDontSee(route('car-landing.brand', 'lada'));
        $this->get(route('car-landing.brand', 'lada'))->assertNotFound();
        $this->get(route('car-landing.model', ['lada', 'vesta']))->assertNotFound();
        $this->get(route('car-landing.generation', ['lada', '2131-4x4', 'i-1993-2019']))->assertNotFound();
        $this->assertNotContains('ВАЗ (Lada)', array_column(app(BatterySelection::class)->brands()['popular_brands'], 'name'));
        $this->get(route('battery-selection', ['brand' => 'ВАЗ (Lada)', 'model' => 'Vesta', 'gen' => 'ВАЗ (Lada) Vesta I 2015 - 2022']))->assertNotFound();

        $path = storage_path('framework/testing/disabled-car-sitemap.xml');
        @unlink($path);
        $this->artisan('sitemap:generate', ['--path' => $path])->assertSuccessful();
        $this->assertStringNotContainsString(route('car-landing.brand', 'lada'), file_get_contents($path));
        @unlink($path);

        $this->postJson('/admin/method/car-brand-visibility?method=saveBrands', ['brands' => []])->assertOk();
        $this->assertDatabaseMissing('disabled_car_brands', ['name' => 'ВАЗ (Lada)']);
        $this->get(route('car-landing.brand', 'lada'))->assertOk();
    }

    public function test_sitemap_button_posts_and_reports_rebuild_result(): void
    {
        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'admin@example.com', 'name' => 'Admin', 'password' => bcrypt('secret'),
        ]), 'moonshine');

        $html = $this->get('/admin/page/car-brand-visibility')->assertOk()->getContent();
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $buttons = (new \DOMXPath($document))->query('//*[contains(@href, "updateSitemap")]');
        $this->assertCount(1, $buttons);
        $this->assertSame('post', $buttons->item(0)->getAttribute('data-async-method'));

        Queue::fake();
        $this->postJson('/admin/method/car-brand-visibility?method=updateSitemap')
            ->assertOk()->assertJsonPath('message', 'Обновление поставлено в очередь.');
        Queue::assertPushed(RebuildSitemap::class);

        $this->get('/admin/page/car-brand-visibility?_fragment-load=sitemap-status')
            ->assertOk()->assertSee('В очереди')->assertSee('disabled', false)->assertDontSee('Отключённые марки');

        $job = Queue::pushed(RebuildSitemap::class)->first();
        app(SitemapRebuild::class)->update($job->id, 'completed', 'Карта сайта обновлена.');
        $this->get('/admin/page/car-brand-visibility?_fragment-load=sitemap-status')
            ->assertOk()->assertSee('Карта сайта обновлена.')->assertSee('Обновить sitemap.xml');
    }

    public function test_product_page_links_to_popular_car_models_after_nightly_refresh(): void
    {
        $product = Product::query()->where('name', 'TITAN 60Ah О.П.')->sole();

        // До пересчёта блока нет: считать «товар → автомобили» на лету слишком долго.
        $this->get(route('product.show', $product))->assertOk()->assertDontSee('Подходит для автомобилей');

        $this->artisan('car-landings:refresh')->assertSuccessful();

        $this->get(route('product.show', $product))
            ->assertOk()
            ->assertSee('Подходит для автомобилей')
            ->assertSee('<a href="'.route('car-landing.model', ['lada', 'vesta']).'" class="car-landing__chip">Lada Vesta</a>', false)
            // У 2107 полярность прямая, а у этой батареи обратная — страницы 2107 в блоке нет.
            ->assertDontSee(route('car-landing.model', ['lada', '2107']), false)
            // Длинной простыни «Все марки» больше нет.
            ->assertDontSee('Все марки');
    }

    public function test_product_page_skips_the_block_when_it_fits_no_popular_brand(): void
    {
        config(['shop.car_landings.popular_brands' => ['bmw']]);
        $product = Product::query()->where('name', 'TITAN 60Ah О.П.')->sole();

        $this->artisan('car-landings:refresh')->assertSuccessful();

        $this->get(route('product.show', $product))->assertOk()->assertDontSee('Подходит для автомобилей');
    }

    public function test_most_common_models_come_first_and_their_number_is_limited(): void
    {
        $product = Product::query()->where('name', 'TITAN 60Ah О.П.')->sole();

        $this->artisan('car-landings:refresh')->assertSuccessful();

        $models = app(CarLandingCatalog::class)->linksForProduct($product->id)['models'];

        $this->assertLessThanOrEqual(2, count($models), 'у одной марки не больше двух моделей');
        // У Vesta в данных больше всего записей (поколения и моторы) — она идёт первой.
        $this->assertSame('Lada Vesta', $models[0]['name']);
    }

    public function test_model_page_links_to_battery_category_but_not_to_the_bare_selection_page(): void
    {
        $this->get(route('car-landing.model', ['lada', 'vesta']))
            ->assertOk()
            ->assertSee('Другие аккумуляторы в каталоге')
            ->assertSee('<a href="'.route('category.show', $this->batteries).'" class="car-landing__chip">Аккумуляторы</a>', false)
            // Подбор без параметров машины отдаёт 404 — ссылаться на него нельзя.
            ->assertDontSee(route('battery-selection'), false);
    }

    public function test_landing_variants_point_canonical_to_the_clean_address(): void
    {
        $this->get(route('car-landing.model', ['lada', 'vesta', 'sort' => 'price_asc', 'limit' => 50]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('car-landing.model', ['lada', 'vesta']).'">', false);
    }

    public function test_landings_have_breadcrumb_structured_data(): void
    {
        $names = function (string $url): array {
            // Фасад JsonLdMulti живёт весь тест, поэтому берём крошки последнего запроса.
            preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $this->get($url)->assertOk()->getContent(), $matches);
            $breadcrumbs = collect($matches[1])->map(fn (string $json): array => json_decode($json, true))->where('@type', 'BreadcrumbList')->last();

            return array_column($breadcrumbs['itemListElement'], 'name');
        };

        $this->assertSame(['Старт-Стоп', 'Подбор АКБ'], $names(route('car-landing.index')));
        $this->assertSame(['Старт-Стоп', 'Подбор АКБ', 'Аккумуляторы для Lada'], $names(route('car-landing.brand', 'lada')));
        $this->assertSame(['Старт-Стоп', 'Подбор АКБ', 'Аккумуляторы для Lada', 'Vesta'], $names(route('car-landing.model', ['lada', 'vesta'])));
        $this->assertSame(['Старт-Стоп', 'Подбор АКБ', 'Аккумуляторы для Lada', '2131 (4x4)', 'I 1993 - 2019'], $names(route('car-landing.generation', ['lada', '2131-4x4', 'i-1993-2019'])));
    }

    public function test_generation_page_offers_engines_when_they_need_different_batteries(): void
    {
        $this->fitment('2131 (4x4)', 'I 1993 - 2019', 'Прямая', '60 Ач', engine: '1.7 бензин');
        $this->fitment('2131 (4x4)', 'I 1993 - 2019', 'Обратная', '60 Ач', engine: '1.8 бензин');

        $this->get(route('car-landing.generation', ['lada', '2131-4x4', 'i-1993-2019']))
            ->assertOk()
            ->assertSee('Разным двигателям подходят разные аккумуляторы')
            ->assertSee(e(route('battery-selection', ['brand' => 'ВАЗ (Lada)', 'model' => '2131 (4x4)', 'gen' => 'I 1993 - 2019', 'engine' => '1.7 бензин'])), false);

        $this->get(route('car-landing.generation', ['lada', 'vesta', 'i-2015-2022']))
            ->assertOk()
            ->assertDontSee('Разным двигателям подходят разные аккумуляторы');
    }

    public function test_fitment_edit_shows_on_landing_without_waiting_for_night(): void
    {
        $this->get(route('car-landing.brand', 'kia'))->assertSee(route('car-landing.model', ['kia', 'rio']));

        BatteryFitment::query()->where('model', 'Rio')->sole()->update(['model' => 'Ceed']);

        $this->get(route('car-landing.brand', 'kia'))
            ->assertSee(route('car-landing.model', ['kia', 'ceed']))
            ->assertDontSee(route('car-landing.model', ['kia', 'rio']));
    }

    public function test_brand_page_lists_only_models_with_products(): void
    {
        $this->get(route('car-landing.brand', 'lada'))
            ->assertOk()
            ->assertSee('<title>Аккумуляторы для Lada — купить в Уфе | Старт-Стоп</title>', false)
            ->assertSee('<h1>Аккумуляторы для Lada</h1>', false)
            ->assertSeeInOrder(['Lada 2107', 'Lada Vesta'])
            ->assertSee(route('car-landing.model', ['lada', 'vesta']))
            ->assertDontSee('Largus')
            ->assertDontSee('XRAY');
    }

    public function test_suzuki_wagon_r_and_wagon_r_plus_keep_separate_products_after_refresh(): void
    {
        $this->suzukiFitments();
        app(CarLandingCatalog::class)->refresh();

        $wagon = route('car-landing.model', ['suzuki', 'wagon-r']);
        $plus = route('car-landing.model', ['suzuki', 'wagon-r-plus']);
        $this->get(route('car-landing.brand', 'suzuki'))->assertOk()
            ->assertSee('href="'.$wagon.'"', false)
            ->assertSee('href="'.$plus.'"', false);
        $this->get($wagon)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$wagon.'">', false)
            ->assertSee('TITAN 60Ah П.П.')
            ->assertDontSee('ZUBR 62Ah О.П.');
        $this->get($plus)->assertOk()
            ->assertSee('<h1>Аккумулятор для Suzuki Wagon R+</h1>', false)
            ->assertSee('<link rel="canonical" href="'.$plus.'">', false)
            ->assertSee('ZUBR 62Ah О.П.')
            ->assertSee($plus.'/i-1997-2000')
            ->assertSee($plus.'/ii-2000-2008');
    }

    public function test_only_old_suzuki_wagon_r_plus_generations_redirect_to_their_canonical_pages(): void
    {
        $this->suzukiFitments();
        $old = route('car-landing.model', ['suzuki', 'wagon-r']);
        $plus = route('car-landing.model', ['suzuki', 'wagon-r-plus']);

        foreach (['i-1997-2000', 'ii-2000-2008'] as $generation) {
            $target = $plus.'/'.$generation;
            $this->get($old.'/'.$generation.'?yclid=123&limit=24&unknown=1')
                ->assertStatus(301)
                ->assertRedirect($target.'?limit=24&yclid=123');
            $this->get($target)->assertOk()->assertSee('<link rel="canonical" href="'.$target.'">', false);
        }

        $this->get($old.'/iii-2008-2012')->assertNotFound();
    }

    public function test_legacy_suzuki_link_does_not_redirect_to_a_missing_generation(): void
    {
        $this->fitment('Wagon R', null, 'Прямая', '60 Ач', brand: 'Suzuki');
        $this->get('/akkumulyator-dlya/suzuki/wagon-r/i-1997-2000')->assertNotFound();
    }

    public function test_other_models_with_a_plus_keep_their_existing_urls(): void
    {
        $this->fitment('Prius v (+)', null, 'Обратная', '60 Ач', brand: 'Toyota');
        $this->fitment('Qashqai+2', null, 'Обратная', '60 Ач', brand: 'Nissan');

        $this->get('/akkumulyator-dlya/toyota/prius-v')->assertOk()->assertSee('Toyota Prius v (+)');
        $this->get('/akkumulyator-dlya/nissan/qashqai2')->assertOk()->assertSee('Nissan Qashqai+2');
    }

    public function test_model_page_merges_spellings_and_shows_fitting_products(): void
    {
        $this->get(route('car-landing.model', ['lada', 'vesta']))
            ->assertOk()
            ->assertSee('<title>Аккумулятор для Lada Vesta — купить в Уфе | Старт-Стоп</title>', false)
            ->assertSee('<meta name="description" content="Аккумуляторы для Lada Vesta в Уфе — 2 подходящих аккумулятора, ёмкость 55–65 Ач. В наличии от 7 000 ₽ без обмена.', false)
            ->assertSee('<div class="car-landing__spec-value">от 7 000 ₽</div>', false)
            ->assertSee('<link rel="canonical" href="'.route('car-landing.model', ['lada', 'vesta']).'">', false)
            ->assertSee('<h1>Аккумулятор для Lada Vesta</h1>', false)
            ->assertSee('TITAN 60Ah О.П.')
            ->assertSee('ZUBR 62Ah О.П.')
            ->assertDontSee('TITAN 60Ah П.П.')
            ->assertSee('с обратной полярностью')
            ->assertSee('длиной корпуса 242–246 мм и высотой до 190 мм')
            ->assertSee('Полярность, «+» справа')
            ->assertSee('2 варианта, 1 в наличии')
            ->assertSee(route('car-landing.model', ['lada', '2107']));
    }

    public function test_order_only_model_does_not_advertise_an_in_store_price(): void
    {
        Product::query()->update(['quantity' => 0, 'supplier_quantity' => 50]);

        $this->get(route('car-landing.model', ['lada', 'vesta']))
            ->assertDontSee('В наличии от')
            ->assertSee('<div class="car-landing__spec-value">Под заказ</div>', false);
    }

    public function test_unavailable_model_has_no_starting_price(): void
    {
        Product::query()->update(['quantity' => 0, 'supplier_quantity' => 0]);

        $this->get(route('car-landing.model', ['lada', 'vesta']))
            ->assertDontSee('В наличии от')
            ->assertSee('<div class="car-landing__spec-value">Нет в наличии</div>', false);
    }

    public function test_generation_table_strips_model_and_skips_duplicate_rows(): void
    {
        $html = $this->get(route('car-landing.model', ['lada', 'vesta']))->getContent();

        preg_match('#<tbody>(.*?)</tbody>#s', $html, $table);

        $this->assertSame(4, substr_count($table[1], '<tr>'));
        $this->assertSame(1, substr_count($table[1], '<td>I 2015 - 2022</td>'));
        $this->assertStringContainsString('<td>Все годы</td>', $table[1]);
        $this->assertStringContainsString('<td>I Рестайлинг 2022 - н.в.</td>', $table[1]);
        $this->assertStringContainsString('<td>I 2015 - 2022 1.8</td>', $table[1]);
        // Две записи одного поколения — одна строка с объединёнными значениями по возрастанию.
        $this->assertMatchesRegularExpression('#<td>I 2015 - 2022</td>\s*<td>55, 60, 62</td>\s*<td>Обратная</td>\s*<td>\s*<ul class="car-landing__dims">\s*<li class="car-landing__dim">242×175×190</li>\s*<li class="car-landing__dim">246×175×190</li>#u', $table[1]);
    }

    public function test_polarity_lists_are_shown_without_universal(): void
    {
        $this->fitment('2107', 'ВАЗ (Lada) 2107 1982 - 2012', 'Прямая, Универсальная', '60 Ач', engine: '1.5 бензин');

        $this->get(route('car-landing.model', ['lada', '2107']))
            ->assertOk()
            ->assertSee('<div class="car-landing__spec-value">Прямая</div>', false)
            ->assertDontSee('Универсальная');
    }

    public function test_pages_without_products_disabled_brands_and_skipped_models_are_not_found(): void
    {
        $this->get(route('car-landing.model', ['lada', 'largus']))->assertNotFound();
        $this->get(route('car-landing.model', ['lada', 'xray-concept']))->assertNotFound();
        $this->get(route('car-landing.model', ['lada', 'net-takoy']))->assertNotFound();
        // Группы спецтехники в посадочные не попадают, даже если АКБ подходят.
        BatteryFitment::query()->create(['brand' => 'Грузовики', 'model' => 'КамАЗ', 'capacity' => '60 Ач', 'polarity' => 'Обратная']);
        $this->get(route('car-landing.brand', 'gruzoviki'))->assertNotFound();
    }

    public function test_generation_pages_with_own_products_and_navigation(): void
    {
        $generationUrl = route('car-landing.generation', ['lada', '2131-4x4', 'i-1993-2019']);

        $this->get(route('car-landing.model', ['lada', '2131-4x4']))
            ->assertOk()
            ->assertSeeInOrder(['Все поколения', 'I 1993 - 2019', 'I Рестайлинг 2019 - 2021'])
            ->assertSee($generationUrl);

        $this->get($generationUrl)
            ->assertOk()
            ->assertSee('<title>Аккумулятор для Lada 2131 (4x4) I 1993 - 2019 — купить в Уфе | Старт-Стоп</title>', false)
            ->assertSee('<h1>Аккумулятор для Lada 2131 (4x4) I 1993 - 2019</h1>', false)
            ->assertSee('<link rel="canonical" href="'.$generationUrl.'">', false)
            ->assertSee('TITAN 60Ah П.П.')
            ->assertDontSee('ZUBR 62Ah О.П.')
            ->assertSee('car-landing__chip car-landing__chip_active">I 1993 - 2019', false);
    }

    public function test_selection_with_the_same_batteries_as_the_model_points_directly_to_the_model(): void
    {
        $this->get(route('battery-selection', [
            'brand' => 'ВАЗ (Lada)', 'model' => 'Vesta', 'gen' => 'ВАЗ (Lada) Vesta I 2015 - 2022',
        ]))->assertSee('<link rel="canonical" href="'.route('car-landing.model', ['lada', 'vesta']).'">', false)
            ->assertSee('В наличии от 7 000 ₽ без обмена.">', false);
    }

    public function test_empty_selection_keeps_its_address_without_advertising_stock_from_other_generations(): void
    {
        $this->fitment('Vesta', 'Без совпадений', 'Обратная', '75 Ач', '278x175x190');
        $url = route('battery-selection', ['brand' => 'ВАЗ (Lada)', 'model' => 'Vesta', 'gen' => 'Без совпадений']);

        $this->get($url)
            ->assertSee('<link rel="canonical" href="'.e($url).'">', false)
            ->assertSee('<meta name="description" content="Аккумуляторы для ВАЗ (Lada) Vesta Без совпадений в Уфе.', false)
            ->assertDontSee('В наличии от');
    }

    public function test_selection_matching_only_its_generation_points_to_the_generation(): void
    {
        $this->get(route('battery-selection', [
            'brand' => 'ВАЗ (Lada)', 'model' => '2131 (4x4)', 'gen' => 'ВАЗ (Lada) 2131 (4x4) I Рестайлинг 2019 - 2021',
            'sort' => 'price_asc', 'utm_source' => 'test',
        ]))->assertSee('<link rel="canonical" href="'.route('car-landing.generation', ['lada', '2131-4x4', 'i-restailing-2019-2021']).'">', false);
    }

    public function test_engine_with_a_narrower_selection_has_its_own_canonical_and_description(): void
    {
        $this->fitment('2131 (4x4)', 'I 1993 - 2019', 'Прямая', '60 Ач', engine: '1.7 бензин');
        $this->fitment('2131 (4x4)', 'I 1993 - 2019', 'Обратная', '60 Ач', engine: '1.8 бензин');
        $params = ['brand' => 'ВАЗ (Lada)', 'model' => '2131 (4x4)', 'gen' => 'I 1993 - 2019', 'engine' => '1.7 бензин'];

        $this->get(route('battery-selection', [...$params, 'sort' => 'price_asc', 'utm_source' => 'test']))
            ->assertSee('<link rel="canonical" href="'.e(route('battery-selection', $params)).'">', false)
            ->assertSee('<meta name="description" content="Аккумуляторы для ВАЗ (Lada) 2131 (4x4) I 1993 - 2019 1.7 бензин в Уфе.', false);
    }

    public function test_generation_with_same_products_as_model_points_canonical_to_model(): void
    {
        $this->get(route('car-landing.generation', ['lada', 'vesta', 'i-2015-2022']))
            ->assertOk()
            ->assertSee('<h1>Аккумулятор для Lada Vesta I 2015 - 2022</h1>', false)
            ->assertSee('<link rel="canonical" href="'.route('car-landing.model', ['lada', 'vesta']).'">', false);
    }

    public function test_selector_leads_to_landing_pages(): void
    {
        $response = $this->get(route('home'))->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent());
        $links = (new \DOMXPath($document))->query('//a[@href="'.route('car-landing.index').'"]');

        $this->assertNotFalse($links);
        $this->assertTrue(collect(iterator_to_array($links))->contains(
            fn (\DOMNode $link): bool => str_contains($link->textContent, 'Все марки и модели'),
        ));

        // Поколения с посадочными страницами: без марки в подписи, по годам, со ссылками.
        $this->getJson(route('battery-filter.generations', ['brand' => 'ВАЗ (Lada)', 'model' => '2131 (4x4)']))
            ->assertOk()
            ->assertJsonPath('0.name', 'I 1993 - 2019')
            ->assertJsonPath('0.url', route('car-landing.generation', ['lada', '2131-4x4', 'i-1993-2019']))
            ->assertJsonPath('1.name', 'I Рестайлинг 2019 - 2021')
            ->assertJsonCount(2);

        // Одно поколение — сразу страница модели.
        $this->getJson(route('battery-filter.generations', ['brand' => 'ВАЗ (Lada)', 'model' => '2107']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.url', route('car-landing.model', ['lada', '2107']));

        $this->get(route('battery-selection', ['brand' => 'ВАЗ (Lada)', 'model' => 'Vesta', 'gen' => 'ВАЗ (Lada) Vesta I 2015 - 2022']))
            ->assertOk()
            ->assertSee('Все аккумуляторы для Lada Vesta')
            ->assertSee(route('car-landing.model', ['lada', 'vesta']));
    }

    public function test_cached_fitment_reflects_lost_and_restored_prices_on_the_next_visit(): void
    {
        $product = Product::query()->where('name', 'TITAN 60Ah П.П.')->sole();
        $url = route('car-landing.model', ['lada', '2107']);
        $this->get($url)->assertOk()->assertSee($product->name);

        $product->update(['price' => 0]);
        $this->get($url)->assertNotFound();

        $product->update(['price' => 7100]);
        $this->get($url)->assertOk()->assertSee($product->name);
    }

    public function test_calculation_is_cached_until_nightly_refresh(): void
    {
        // Как Redis: значения сериализуются, объекты обратно не восстанавливаются.
        config(['cache.stores.array.serialize' => true]);

        $this->assertSame(9, app(CarLandingCatalog::class)->refresh());

        // Новый аккумулятор под 2107 днём на страницах не появляется…
        $this->battery('AKOM 60Ah П.П.', ['Прямая', '55 - 65 Ah', 'Евро L2 (242 x 175 x 190 мм)'], price: 6000);

        $catalog = app(CarLandingCatalog::class);
        $model = $catalog->model($catalog->brand('lada'), '2107');
        $this->assertSame('Lada 2107', $model->fullName());
        $this->assertCount(1, $catalog->productIds($model));

        // …а после ночного пересчёта — да.
        $this->artisan('car-landings:refresh')->expectsOutput('Посадочные страницы пересчитаны: 9')->assertSuccessful();

        $catalog = app(CarLandingCatalog::class);
        $this->assertCount(2, $catalog->productIds($catalog->model($catalog->brand('lada'), '2107')));
    }

    public function test_sitemap_includes_landing_pages(): void
    {
        $this->suzukiFitments();
        $directory = storage_path('framework/testing/sitemap-car');
        @mkdir($directory, 0777, true);

        $this->artisan('sitemap:generate', ['--path' => "{$directory}/sitemap.xml"])->assertSuccessful();

        $xml = file_get_contents("{$directory}/sitemap.xml");
        array_map('unlink', glob("{$directory}/*.xml"));
        rmdir($directory);

        $this->assertStringContainsString('<loc>'.route('car-landing.brand', 'lada').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.route('car-landing.model', ['lada', 'vesta']).'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.route('car-landing.generation', ['lada', '2131-4x4', 'i-1993-2019']).'</loc>', $xml);
        // Поколение с тем же набором, что у модели, — копия её страницы.
        $this->assertStringNotContainsString('vesta/i-2015-2022', $xml);
        $this->assertStringNotContainsString('largus', $xml);
        $this->assertStringContainsString('<loc>'.route('car-landing.model', ['suzuki', 'wagon-r']).'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.route('car-landing.model', ['suzuki', 'wagon-r-plus']).'</loc>', $xml);
        $this->assertStringContainsString('/suzuki/wagon-r-plus/i-1997-2000</loc>', $xml);
        $this->assertStringContainsString('/suzuki/wagon-r-plus/ii-2000-2008</loc>', $xml);
        $this->assertStringNotContainsString('/suzuki/wagon-r/', $xml);
    }

    private function suzukiFitments(): void
    {
        $this->fitment('Wagon R', null, 'Прямая', '60 Ач', brand: 'Suzuki');
        $this->fitment('Wagon R+', 'I 1997 - 2000', 'Прямая', '60 Ач', brand: 'Suzuki');
        $this->fitment('Suzuki Wagon R+', 'II 2000 - 2008', 'Обратная', '62 Ач', brand: 'Suzuki');
    }

    /**
     * @param  list<string>  $values
     */
    private function attribute(int $id, string $name, array $values): void
    {
        $attribute = Attribute::query()->forceCreate(['id' => $id, 'name' => $name]);
        $attribute->values()->createMany(array_map(fn (string $value) => ['value' => $value], $values));
    }

    private function fitment(string $model, ?string $generation, string $polarity, string $capacity, string $dims = '242x175x190', ?string $engine = null, string $brand = 'ВАЗ (Lada)'): void
    {
        BatteryFitment::query()->create([
            'brand' => $brand,
            'model' => $model,
            'generation' => $generation,
            'engine' => $engine,
            'capacity' => $capacity,
            'polarity' => $polarity,
            'dims' => $dims,
        ]);
    }

    /**
     * @param  list<string>  $values
     */
    private function battery(string $name, array $values, int $price, int $quantity = 0): void
    {
        $product = Product::query()->create([
            'name' => $name,
            'slug' => str($name)->slug()->value(),
            'price' => $price,
            'quantity' => $quantity,
            'status' => true,
        ]);

        $product->attributeValues()->attach(AttributeValue::query()->whereIn('value', $values)->pluck('id'));
        $product->categories()->attach($this->batteries);
    }
}
