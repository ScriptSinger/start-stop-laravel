<?php

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\BatteryFitment;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminNavigationFiltersTest extends TestCase
{
    use RefreshDatabase;

    private Attribute $capacity;

    private Attribute $polarity;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'admin@example.com',
            'name' => 'Admin',
            'password' => bcrypt('secret'),
        ]);

        $this->actingAs($admin, 'moonshine');

        $this->capacity = Attribute::query()->create(['name' => 'Ёмкость (Ah)', 'sort_order' => 1]);
        $this->capacity->values()->createMany([['value' => '55 - 65 Ah'], ['value' => '100 - 110 Ah']]);

        $this->polarity = Attribute::query()->create(['name' => 'Полярность', 'sort_order' => 2]);
        $this->polarity->values()->createMany([['value' => 'Обратная'], ['value' => 'Прямая']]);

        $titan = Manufacturer::query()->create(['name' => 'TITAN', 'slug' => 'titan']);
        $batteries = Category::query()->create(['name' => 'Аккумуляторы', 'slug' => 'akkumulyatori']);

        $this->makeProduct('TITAN 60Ah О.П.', ['code' => '56068', 'manufacturer_id' => $titan->id, 'quantity' => 3], ['55 - 65 Ah', 'Обратная'], $batteries);
        $this->makeProduct('TITAN 60Ah П.П.', ['manufacturer_id' => $titan->id], ['55 - 65 Ah', 'Прямая'], $batteries);
        $this->makeProduct('DELKOR 100Ah О.П.', ['code' => '115D31L'], ['100 - 110 Ah', 'Обратная'], $batteries);
        $this->makeProduct('Архивный аккумулятор', ['status' => false], []);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function indexPages(): array
    {
        return [
            'товары' => ['/admin/resource/product-resource/product-index-page'],
            'категории' => ['/admin/resource/category-resource/category-index-page'],
            'производители' => ['/admin/resource/manufacturer-resource/manufacturer-index-page'],
            'подбор АКБ' => ['/admin/resource/battery-fitment-resource/battery-fitment-index-page'],
            'характеристики' => ['/admin/resource/attribute-resource/attribute-index-page'],
        ];
    }

    #[DataProvider('indexPages')]
    public function test_index_page_with_filters_renders(string $url): void
    {
        $this->get($url)->assertOk();
    }

    public function test_admin_interface_is_in_russian(): void
    {
        $this->get('/admin/resource/product-resource/product-index-page')
            ->assertOk()
            ->assertSee('Фильтры')
            ->assertSee('Создать')
            ->assertDontSee('>Filters<', false)
            ->assertDontSee('>Create<', false);
    }

    public function test_prices_are_shown_without_trailing_zeros(): void
    {
        $this->productTable(['search' => '115D31L'])
            ->assertSee('9 000 ₽')
            ->assertDontSee('9000.0000');

        $product = Product::query()->where('code', '115D31L')->firstOrFail();
        $product->update(['supplier_price' => 10900.5]);

        $this->get("/admin/resource/product-resource/product-form-page/{$product->id}")
            ->assertOk()
            ->assertSee('name="price"', false)
            ->assertSee('value="9000"', false)
            ->assertSee('value="10900.5"', false)
            ->assertSee('step="0.01"', false)
            ->assertDontSee('.0000', false);
    }

    public function test_price_filter_is_not_prefilled(): void
    {
        $html = $this->get('/admin/resource/product-resource/product-index-page')->assertOk()->getContent();

        // Без nullable() Range подставлял «от 0 до 1», и любой поиск по
        // фильтрам отсекал все товары дороже 1 ₽.
        $this->assertMatchesRegularExpression("/\\['range_from_filter_price'\\]:\\s*'',\\s*\\['range_to_filter_price'\\]:\\s*'',/", $html);
    }

    public function test_product_name_filter_matches_words_in_any_order_and_comma_alternatives(): void
    {
        $this->productTable(['filter' => ['name' => 'О.П. TITAN, DELKOR 100']])
            ->assertSee('TITAN 60Ah О.П.')
            ->assertSee('DELKOR 100Ah О.П.')
            ->assertDontSee('TITAN 60Ah П.П.');
    }

    public function test_product_picker_searches_and_filters_by_selected_product(): void
    {
        $product = Product::query()->where('code', '115D31L')->firstOrFail();

        $this->get('/admin/resource/product-resource/product-index-page')
            ->assertDontSee('Подобрать товар')
            ->assertSee('data-product-search-url', false);
        $this->getJson('/admin/method/product-index-page/product-resource?method=searchProducts')
            ->assertOk()->assertJsonCount(4, 'options');
        $this->getJson('/admin/method/product-index-page/product-resource?'.http_build_query(['method' => 'searchProducts', 'query' => '100 DELKOR']))
            ->assertOk()->assertJsonPath('options.0.value', (string) $product->id);
        $this->getJson('/admin/method/product-index-page/product-resource?'.http_build_query(['method' => 'searchProducts', 'query' => '115D31L']))
            ->assertOk()->assertJsonPath('options.0.value', (string) $product->id);
        $this->productTable(['filter' => ['name' => $product->name.' · ID '.$product->id]])
            ->assertSee('DELKOR 100Ah О.П.')
            ->assertDontSee('TITAN 60Ah');
        $this->productTable(['filter' => ['name' => '115D31L']])
            ->assertSee('DELKOR 100Ah О.П.')
            ->assertDontSee('TITAN 60Ah');
        $this->productTable(['filter' => ['name' => (string) $product->id]])
            ->assertSee('DELKOR 100Ah О.П.');
    }

    public function test_filter_by_category_with_empty_price_range(): void
    {
        $category = Category::query()->where('slug', 'akkumulyatori')->firstOrFail();

        $this->productTable(['filter' => [
            'categories' => [$category->id],
            'price' => ['from' => '', 'to' => ''],
        ]])
            ->assertSee('TITAN 60Ah О.П.')
            ->assertSee('DELKOR 100Ah О.П.')
            ->assertDontSee('Архивный аккумулятор');
    }

    public function test_category_filter_includes_subcategories_and_shows_paths(): void
    {
        $oils = Category::query()->create(['name' => 'Автомасла', 'slug' => 'avtomasla']);
        $gear = Category::query()->create(['name' => 'Трансмиссионное масло', 'slug' => 'transmissionnoe', 'parent_id' => $oils->id]);
        $this->makeProduct('Лукойл ТМ-5', [], [], $gear);

        $this->productTable(['filter' => ['categories' => [$oils->id]]])
            ->assertSee('Лукойл ТМ-5')
            ->assertDontSee('TITAN 60Ah О.П.');

        // Фильтр применили, листая длинный список: страница 112 — за пределами результата.
        $this->productTable(['page' => 112, 'filter' => ['categories' => [$oils->id]]])
            ->assertSee('Лукойл ТМ-5');

        $this->get('/admin/resource/product-resource/product-index-page')
            ->assertOk()
            ->assertSee('Автомасла › Трансмиссионное масло');
    }

    public function test_products_sort_by_category_name(): void
    {
        $lamps = Category::query()->create(['name' => 'Лампы', 'slug' => 'lampy']);
        $this->makeProduct('H7 Philips', [], [], $lamps);

        // «Аккумуляторы» раньше «Ламп», внутри категории — по названию.
        $this->productTable(['sort' => 'categories'])
            ->assertSeeInOrder(['DELKOR 100Ah О.П.', 'TITAN 60Ah О.П.', 'H7 Philips']);
        $this->productTable(['sort' => '-categories'])
            ->assertSeeInOrder(['H7 Philips', 'DELKOR 100Ah О.П.']);
    }

    public function test_battery_fitments_filters_and_sorting(): void
    {
        BatteryFitment::query()->create(['brand' => 'ВАЗ (Lada)', 'model' => 'Vesta', 'generation' => 'I 2015 - 2022', 'engine' => '1.6 (106 л.с.)', 'capacity' => '55 Ач, 60 Ач', 'polarity' => 'Обратная, Универсальная', 'terminals' => 'standard']);
        BatteryFitment::query()->create(['brand' => 'ВАЗ (Lada)', 'model' => '2107', 'capacity' => '60 Ач', 'polarity' => 'Прямая']);
        BatteryFitment::query()->create(['brand' => 'Acura', 'model' => 'ILX', 'capacity' => '70 Ач', 'polarity' => 'Прямая', 'terminals' => 'thin']);
        BatteryFitment::query()->create(['brand' => 'Без данных', 'model' => 'Пусто']);

        $table = fn (array $query) => $this->get('/admin/component/battery-fitment-index-page/battery-fitment-resource?'.http_build_query([
            '_component_name' => 'index-table-battery-fitment-resource',
            ...$query,
        ]))->assertOk();

        // По умолчанию — по марке по алфавиту.
        $table([])->assertSeeInOrder(['Acura', 'ВАЗ (Lada)'])->assertSee('Узкие (азиатские)');

        $table(['filter' => ['brand' => 'ВАЗ (Lada)', 'model' => 'est']])
            ->assertSee('Vesta')->assertDontSee('2107')->assertDontSee('ILX');
        $table(['filter' => ['polarity' => 'Обратная']])
            ->assertSee('Vesta')->assertDontSee('ILX');
        $table(['filter' => ['capacity' => '70']])
            ->assertSee('ILX')->assertDontSee('Vesta');
        $table(['filter' => ['terminals' => 'thin']])
            ->assertSee('ILX')->assertDontSee('Vesta');
        $table(['filter' => ['without_data' => '1']])
            ->assertSee('Пусто')->assertDontSee('ILX');
        $table(['sort' => '-model'])->assertSeeInOrder(['Vesta', 'ILX', '2107']);
    }

    public function test_product_list_shows_linked_categories(): void
    {
        $category = Category::query()->where('slug', 'akkumulyatori')->firstOrFail();

        $this->productTable(['search' => '115D31L'])
            ->assertSee('Аккумуляторы')
            ->assertSee("/admin/resource/category-resource/category-form-page/{$category->id}", false);
    }

    public function test_search_finds_product_by_code(): void
    {
        $this->productTable(['search' => '115D31L'])
            ->assertSee('DELKOR 100Ah О.П.')
            ->assertDontSee('TITAN 60Ah');
    }

    public function test_filter_by_manufacturer(): void
    {
        $titan = Manufacturer::query()->where('slug', 'titan')->firstOrFail();

        $this->productTable(['filter' => ['manufacturer_id' => $titan->id]])
            ->assertSee('TITAN 60Ah О.П.')
            ->assertSee('TITAN 60Ah П.П.')
            ->assertDontSee('DELKOR');
    }

    public function test_attribute_filter_combines_values_with_or_inside_attribute_and_with_and_across_attributes(): void
    {
        $this->productTable(['filter' => ['attribute_values' => [
            $this->value('55 - 65 Ah'),
            $this->value('100 - 110 Ah'),
            $this->value('Обратная'),
        ]]])
            ->assertSee('TITAN 60Ah О.П.')
            ->assertSee('DELKOR 100Ah О.П.')
            ->assertDontSee('TITAN 60Ah П.П.');
    }

    public function test_status_and_stock_filters(): void
    {
        $this->productTable(['filter' => ['status' => '0']])
            ->assertSee('Архивный аккумулятор')
            ->assertDontSee('TITAN 60Ah');

        $this->productTable(['filter' => ['stock' => 'in']])
            ->assertSee('TITAN 60Ah О.П.')
            ->assertDontSee('TITAN 60Ah П.П.')
            ->assertDontSee('DELKOR');
    }

    public function test_missing_data_checkbox_filters_only_when_checked(): void
    {
        $this->productTable(['filter' => ['without_manufacturer' => '1']])
            ->assertSee('DELKOR 100Ah О.П.')
            ->assertDontSee('TITAN 60Ah');

        // Неотмеченный чекбокс тоже приходит в запросе — он не должен фильтровать.
        $this->productTable(['filter' => ['without_manufacturer' => '0', 'without_categories' => '0', 'without_image' => '0']])
            ->assertSee('TITAN 60Ah О.П.')
            ->assertSee('DELKOR 100Ah О.П.');

        $this->productTable(['filter' => ['without_categories' => '1']])
            ->assertSee('Архивный аккумулятор')
            ->assertDontSee('DELKOR');
    }

    public function test_product_filters_group_advanced_and_quality_fields_and_open_active_group(): void
    {
        $this->get('/admin/resource/product-resource/product-index-page')
            ->assertOk()
            ->assertSeeInOrder(['Название', 'Производитель', 'Категории', 'Статус', 'Наличие', 'Дополнительные фильтры', 'Качество карточек'])
            ->assertSee('Остаток у поставщика, шт.')
            ->assertSee('placeholder="От"', false)
            ->assertSee('placeholder="До"', false)
            ->assertSee('aria-label="Цена от"', false)
            ->assertSee('aria-label="Цена до"', false);

        $this->get('/admin/resource/product-resource/product-index-page?filter%5Bwithout_image%5D=1')
            ->assertOk()
            ->assertSee('collapse(true)', false)
            ->assertSee('Качество карточек');

        $this->get('/admin/resource/product-resource/product-index-page?filter%5Bexternal_id%5D=123')
            ->assertOk()
            ->assertSee('collapse(true)', false)
            ->assertSee('Дополнительные фильтры');
    }

    public function test_product_list_places_deleted_products_in_filters_instead_of_query_tags(): void
    {
        $html = $this->get('/admin/resource/product-resource/product-index-page')->assertOk()->getContent();

        preg_match_all('/query-tag=([\w-]+)/', $html, $matches);

        $this->assertSame([], array_values(array_unique($matches[1])));
        $this->assertStringContainsString('Удалённые товары', $html);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    public function test_products_sort_by_quantity_and_by_manufacturer_name(): void
    {
        $varta = Manufacturer::query()->create(['name' => 'AAA VARTA', 'slug' => 'varta']);
        $this->makeProduct('VARTA 74Ah', ['manufacturer_id' => $varta->id, 'quantity' => 9], []);

        $this->productTable(['sort' => '-quantity'])
            ->assertSeeInOrder(['VARTA 74Ah', 'TITAN 60Ah О.П.']);

        // По названию производителя (AAA VARTA раньше TITAN), а не по его id.
        $this->productTable(['sort' => 'manufacturer_id'])
            ->assertSeeInOrder(['VARTA 74Ah', 'TITAN 60Ah']);
        $this->productTable(['sort' => '-manufacturer_id'])
            ->assertSeeInOrder(['TITAN 60Ah', 'VARTA 74Ah']);
    }

    private function productTable(array $query): TestResponse
    {
        return $this->get('/admin/component/product-index-page/product-resource?'.http_build_query([
            '_component_name' => 'index-table-product-resource',
            ...$query,
        ]))->assertOk();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $values
     */
    private function makeProduct(string $name, array $attributes, array $values, ?Category $category = null): void
    {
        $product = Product::query()->create([
            'name' => $name,
            'slug' => str($name)->slug()->value(),
            'price' => 9000,
            'status' => true,
            ...$attributes,
        ]);

        $product->attributeValues()->attach(array_map(fn (string $value): int => $this->value($value), $values));

        if ($category) {
            $product->categories()->attach($category);
        }
    }

    private function value(string $value): int
    {
        return AttributeValue::query()->where('value', $value)->value('id');
    }
}
