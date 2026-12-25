<?php

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\SeoCollection;
use App\Models\TradeInType;
use Database\Seeders\BatterySeoCollectionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;
use Tests\TestCase;

class SeoCollectionTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/category/akkumulyatori/p/60-ah';

    private const ADMIN = '/admin/resource/seo-collection-resource';

    private Category $category;

    private AttributeValue $sixty;

    private AttributeValue $other;

    private AttributeValue $efb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::query()->create(['name' => 'Аккумуляторы', 'slug' => 'akkumulyatori', 'status' => true]);
        $capacity = Attribute::query()->create(['name' => 'Емкость', 'is_filterable' => true]);
        $technology = Attribute::query()->create(['name' => 'Технология', 'is_filterable' => true]);
        $this->category->productAttributes()->attach([$capacity->id, $technology->id]);
        $this->sixty = $capacity->values()->create(['value' => '60 Ah']);
        $this->other = $capacity->values()->create(['value' => '62 Ah']);
        $this->efb = $technology->values()->create(['value' => 'EFB']);
        $this->product('Точный', [$this->sixty->id, $this->efb->id]);
        $this->product('Соседний', [$this->other->id, $this->efb->id], 9000);
        $this->product('Обычный', [$this->sixty->id], 7000);
        $this->product('Бесплатный', [$this->sixty->id], 0);
    }

    public function test_initial_collections_use_exact_values_and_keep_edited_content(): void
    {
        $this->seed(BatterySeoCollectionsSeeder::class);
        $this->get('/category/akkumulyatori')->assertOk()->assertSee(url(self::URL))->assertSee(url('/category/akkumulyatori/p/efb'));
        $this->get(self::URL)->assertOk()->assertSee('Точный')->assertSee('Обычный')
            ->assertDontSee('Соседний')->assertDontSee('Бесплатный')
            ->assertSee('<h1>Автомобильные аккумуляторы 60 А·ч в Уфе</h1>', false)
            ->assertSee('<title>Купить аккумулятор 60 А·ч в Уфе — цены | Старт-Стоп</title>', false)
            ->assertSee('<link rel="canonical" href="'.url(self::URL).'">', false)
            ->assertSee('action="'.url(self::URL).'"', false)->assertDontSee('noindex')
            ->assertViewHas('priceMin', 6000)->assertViewHas('priceMax', 7000)
            ->assertViewHas('attributeFacets', fn ($items) => $items->pluck('name')->all() === ['Технология'] && $items->first()->values->first()->count === 1);
        $this->get('/category/akkumulyatori/p/efb')->assertOk()->assertSee('Соседний')->assertSee('Точный')->assertDontSee('Обычный');
        SeoCollection::query()->where('slug', 'efb')->update(['heading' => 'Свой текст']);
        $this->seed(BatterySeoCollectionsSeeder::class);
        $this->assertDatabaseCount('seo_collections', 2);
        $this->get('/category/akkumulyatori/p/efb')->assertSee('Свой текст');
    }

    public function test_filters_and_mobile_count_cannot_escape_collection(): void
    {
        $this->seed(BatterySeoCollectionsSeeder::class);
        $query = '?attr['.$this->efb->attribute_id.'][]='.$this->efb->id;
        $this->get(self::URL.$query)->assertOk()->assertSee('Точный')->assertDontSee('Соседний')->assertDontSee('Обычный')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.url(self::URL).'">', false);
        $this->getJson(self::URL.'/count'.$query)->assertExactJson(['count' => 1]);
        $this->getJson(self::URL.'/count?attr['.$this->other->attribute_id.'][]='.$this->other->id)->assertExactJson(['count' => 0]);
        $this->get(self::URL.'?price_from=10000')->assertOk()->assertSee('noindex')->assertSee('Сбросить фильтр');
        $this->get(self::URL.'?page=2')->assertNotFound();
    }

    public function test_pagination_links_stay_in_the_collection_and_only_the_first_page_is_indexable(): void
    {
        $this->seed(BatterySeoCollectionsSeeder::class);
        for ($i = 1; $i <= 23; $i++) {
            $this->product("Батарея {$i}", [$this->sixty->id]);
        }

        $this->get(self::URL.'?page=2')->assertOk()->assertSee('noindex, follow')
            ->assertSee('<link rel="canonical" href="'.url(self::URL).'?page=2">', false)
            ->assertSee('<link rel="prev" href="'.url(self::URL).'">', false)
            ->assertViewHas('products', fn ($products) => $products->total() === 25 && $products->count() === 1);
    }

    public function test_multiple_conditions_and_live_catalog_changes(): void
    {
        $collection = SeoCollection::factory()->create(['category_id' => $this->category->id, 'slug' => '60-ah', 'status' => true,
            'attribute_value_ids' => [$this->sixty->id, $this->other->id, $this->efb->id]]);
        $this->get(self::URL)->assertOk()->assertSee('noindex')->assertSee('Точный')->assertSee('Соседний')->assertDontSee('Обычный');
        $this->product('Новинка', [$this->sixty->id, $this->efb->id]);
        $this->assertSame(3, $collection->matchingProducts()->count());
        $this->efb->delete();
        $this->get(self::URL)->assertOk()->assertSee('noindex')->assertDontSee('Точный')->assertDontSee('Новинка');
    }

    public function test_only_enabled_nonempty_indexable_pages_are_in_sitemap(): void
    {
        $this->seed(BatterySeoCollectionsSeeder::class);
        Category::query()->create(['name' => 'Другое', 'slug' => 'other']);
        $this->get('/category/other/p/60-ah')->assertNotFound();
        $this->get('/category/other/p/60-ah/count')->assertNotFound();
        SeoCollection::query()->where('slug', 'efb')->update(['indexable' => false]);
        SeoCollection::factory()->create(['category_id' => $this->category->id, 'slug' => 'empty', 'status' => true, 'indexable' => true, 'show_in_catalog' => true]);
        SeoCollection::factory()->create(['category_id' => $this->category->id, 'slug' => 'draft', 'attribute_value_ids' => [$this->sixty->id], 'indexable' => true, 'show_in_catalog' => true]);
        $this->get('/category/akkumulyatori/p/draft')->assertNotFound();
        $this->get('/category/akkumulyatori/p/draft/count')->assertNotFound();
        $this->get('/category/akkumulyatori/p/empty')->assertOk()->assertSee('noindex');
        $this->get('/category/akkumulyatori')->assertDontSee('href="'.url('/category/akkumulyatori/p/empty').'"', false)->assertDontSee('href="'.url('/category/akkumulyatori/p/draft').'"', false);
        $path = storage_path('framework/testing/sitemap-collections.xml');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        $this->artisan('sitemap:generate', ['--path' => $path])->assertSuccessful();
        $xml = file_get_contents($path);
        unlink($path);
        $this->assertStringContainsString('<loc>'.url(self::URL).'</loc>', $xml);
        $this->assertSame(1, substr_count($xml, '/category/akkumulyatori/p/'));
        $this->category->update(['status' => false]);
        $this->get(self::URL)->assertNotFound();
    }

    public function test_admin_can_preview_create_and_edit_a_collection(): void
    {
        $this->asAdmin();
        $this->get('/admin')->assertOk()->assertSee('SEO-подборки');
        $this->get(self::ADMIN.'/seo-collection-form-page')->assertOk()->assertSee('Подходит товаров');
        $data = ['name' => 'Батареи', 'category_id' => $this->category->id, 'slug' => '60-ah',
            'attribute_value_ids' => [(string) $this->sixty->id], 'status' => 1, 'show_in_catalog' => 1, 'indexable' => 1];
        $this->postJson('/admin/reactive/seo-collection-form-page/seo-collection-resource', [
            '_component_name' => 'seo-collection-resource', 'current' => 'attribute_value_ids',
            'values' => ['category_id' => $this->category->id, 'attribute_value_ids' => $data['attribute_value_ids']],
        ])->assertOk()->assertJsonPath('values.matching_count', '2');
        $this->post(self::ADMIN.'/crud', $data)->assertRedirect()->assertSessionHasNoErrors();
        $item = SeoCollection::query()->sole();
        $this->assertSame(2, $item->matchingProducts()->count());
        $this->get(self::URL)->assertOk()->assertSee('<h1>Батареи</h1>', false)->assertDontSee('noindex');
        $this->get(self::ADMIN.'/seo-collection-form-page/'.$item->id)->assertOk();
        $this->get('/admin/component/seo-collection-index-page/seo-collection-resource?_component_name=index-table-seo-collection-resource')->assertOk()->assertSee('Батареи');
        $this->put(self::ADMIN.'/crud/'.$item->id, [...$data, 'attribute_value_ids' => [$this->sixty->id, $this->efb->id]])->assertSessionHasNoErrors();
        $this->assertSame(1, $item->refresh()->matchingProducts()->count());
    }

    public function test_admin_cannot_save_a_duplicate_address_or_missing_condition(): void
    {
        $this->asAdmin();
        $this->seed(BatterySeoCollectionsSeeder::class);
        $this->post(self::ADMIN.'/crud', ['name' => 'Дубликат', 'category_id' => $this->category->id, 'slug' => '60-ah', 'attribute_value_ids' => []])
            ->assertSessionHasErrors(['slug', 'attribute_value_ids'], errorBag: 'seo-collection-resource');
    }

    public function test_admin_can_create_a_case_only_collection_and_change_its_conditions(): void
    {
        $this->asAdmin();
        $l2 = TradeInType::factory()->create(['code' => 'L2']);
        $l3 = TradeInType::factory()->create(['code' => 'L3']);
        $d23 = TradeInType::factory()->create(['code' => 'D23']);
        Product::query()->where('name', 'Точный')->update(['trade_in_type_id' => $l2->id]);
        Product::query()->where('name', 'Обычный')->update(['trade_in_type_id' => $l3->id]);
        Product::query()->where('name', 'Соседний')->update(['trade_in_type_id' => $d23->id]);

        $this->get(self::ADMIN.'/seo-collection-form-page')->assertOk()->assertSee('Тип корпуса')->assertSee('D23');
        $data = ['name' => 'Евро', 'slug' => 'euro', 'category_id' => $this->category->id, 'status' => 1, 'indexable' => 1];
        $cases = ['case_type_ids' => [(string) $l2->id, (string) $l3->id]];
        $this->postJson('/admin/reactive/seo-collection-form-page/seo-collection-resource', [
            '_component_name' => 'seo-collection-resource', 'current' => 'case_type_ids',
            'values' => ['category_id' => $this->category->id, ...$cases, 'attribute_value_ids' => []],
        ])->assertOk()->assertJsonPath('values.matching_count', '2');
        $this->post(self::ADMIN.'/crud', [...$data, ...$cases])->assertRedirect()->assertSessionHasNoErrors();

        $item = SeoCollection::query()->sole();
        $this->assertSame([], $item->attribute_value_ids);
        $this->get(self::ADMIN.'/seo-collection-detail-page/'.$item->id)->assertOk()->assertSee('L2,L3');
        $this->get('/admin/component/seo-collection-index-page/seo-collection-resource?_component_name=index-table-seo-collection-resource')
            ->assertOk()->assertSee('L2,L3');
        $url = '/category/akkumulyatori/p/euro';
        $this->get($url)->assertOk()->assertSee('Точный')->assertSee('Обычный')->assertDontSee('Соседний')
            ->assertDontSee('noindex')->assertViewHas('priceMax', 7000)
            ->assertViewHas('caseTypeFacet', fn ($types) => $types->isEmpty());
        $this->getJson($url.'/count?case_type[]='.$d23->id)->assertExactJson(['count' => 0]);
        $this->getJson($url.'/count?attr['.$this->efb->attribute_id.'][]='.$this->efb->id)->assertExactJson(['count' => 1]);

        $attributes = ['attribute_value_ids' => [$this->efb->id]];
        $this->put(self::ADMIN.'/crud/'.$item->id, [...$data, ...$cases, ...$attributes])->assertSessionHasNoErrors();
        $this->assertSame(['Точный'], $item->refresh()->matchingProducts()->pluck('name')->all());
        $this->get($url)->assertOk()->assertSee('Точный')->assertDontSee('Обычный')->assertDontSee('Соседний');
        $this->put(self::ADMIN.'/crud/'.$item->id, [...$data, ...$attributes])->assertSessionHasNoErrors();
        $this->assertSame(2, $item->refresh()->matchingProducts()->count());
        $this->put(self::ADMIN.'/crud/'.$item->id, [...$data, ...$cases])->assertSessionHasNoErrors();
        $this->assertSame([], $item->refresh()->attribute_value_ids);
    }

    public function test_case_pages_match_catalog_filters_and_hide_if_the_type_is_disabled(): void
    {
        foreach (['L2' => 'Точный', 'L3' => 'Соседний', 'D23' => 'Обычный'] as $code => $name) {
            $type = TradeInType::factory()->create(['code' => $code]);
            Product::query()->where('name', $name)->update(['trade_in_type_id' => $type->id]);
            $item = SeoCollection::factory()->create([
                'category_id' => $this->category->id, 'slug' => strtolower($code), 'name' => $code,
                'status' => true, 'show_in_catalog' => true, 'indexable' => true,
                'case_type_ids' => [$type->id], 'attribute_value_ids' => [],
            ]);
            $url = route('category.collection', [$this->category, $item]);
            $expected = $this->get('/category/akkumulyatori?case_type[]='.$type->id)->assertOk()->viewData('products');
            $this->get($url)->assertOk()->assertSee($name)
                ->assertViewHas('products', fn ($products) => $products->modelKeys() === $expected->modelKeys());
            $this->getJson($url.'/count')->assertExactJson(['count' => 1]);
            $this->get('/category/akkumulyatori')->assertSee('href="'.$url.'"', false);

            $type->update(['is_active' => false]);
            $this->getJson($url.'/count')->assertExactJson(['count' => 0]);
            $this->get($url)->assertOk()->assertSee('noindex, follow')->assertDontSee($name);
            $this->get('/category/akkumulyatori')->assertDontSee('href="'.$url.'"', false);
        }
    }

    public function test_invalid_case_cannot_broaden_an_attribute_collection(): void
    {
        $this->asAdmin();
        $type = TradeInType::factory()->create();
        $data = ['category_id' => $this->category->id, 'name' => 'Корпус', 'slug' => 'case',
            'case_type_ids' => [$type->id], 'attribute_value_ids' => [$this->sixty->id]];
        $item = SeoCollection::factory()->create($data);
        $type->update(['is_active' => false]);
        $this->assertSame(0, $item->matchingProducts()->count());
        $this->get(self::ADMIN.'/seo-collection-form-page/'.$item->id)->assertOk()->assertSee($type->code.' (отключён)');
        $this->post(self::ADMIN.'/crud', [...$data, 'slug' => 'new-case'])
            ->assertSessionHasErrors(['case_type_ids.0'], errorBag: 'seo-collection-resource');
        $type->delete();
        $this->assertSame(0, $item->matchingProducts()->count());
        $this->get(self::ADMIN.'/seo-collection-form-page/'.$item->id)->assertOk()->assertSee('Удалённый тип №'.$type->id);
    }

    private function asAdmin(): void
    {
        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'admin@example.com', 'name' => 'Admin', 'password' => bcrypt('secret'),
        ]), 'moonshine');
    }

    /** @param list<int> $values */
    private function product(string $name, array $values, int $price = 6000): void
    {
        $product = Product::query()->create(['name' => $name, 'slug' => str($name)->slug()->value(), 'price' => $price, 'status' => true]);
        $product->categories()->attach($this->category);
        $product->attributeValues()->attach($values);
    }
}
