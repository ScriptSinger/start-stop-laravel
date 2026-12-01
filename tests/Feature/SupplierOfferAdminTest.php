<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;
use App\Services\Backup\DatabaseBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;
use Tests\TestCase;

class SupplierOfferAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_link_change_and_unlink_require_review_and_recalculate_products(): void
    {
        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'editor@example.com', 'name' => 'Editor', 'password' => bcrypt('secret'),
        ]), 'moonshine');
        $this->mock(DatabaseBackup::class, fn (MockInterface $backup) => $backup->shouldNotReceive('create'));
        $supplier = Supplier::factory()->create(['is_active' => true, 'ignore_quantity' => true, 'markup_percent' => 20]);
        $old = Product::query()->create(['name' => 'Старый товар', 'slug' => 'old-product', 'price' => 1000, 'quantity' => 0, 'status' => true, 'supplier_id' => $supplier->id, 'supplier_price' => 1200, 'supplier_quantity' => 5]);
        $new = Product::query()->create(['name' => 'Новый товар', 'slug' => 'new-product', 'price' => 1000, 'quantity' => 0, 'status' => true]);
        $offer = SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Позиция поставщика', 'product_id' => $old->id, 'cost' => 1000, 'quantity' => 5, 'in_price' => true]);
        $url = '/admin/method/supplier-offer-index-page/supplier-offer-resource?method=';
        $tableUrl = '/admin/component/supplier-offer-index-page/supplier-offer-resource?_component_name=index-table-supplier-offer-resource';
        $this->get($tableUrl)->assertOk()->assertSee('Привязать')->assertSee('Текущая цена на сайте')->assertDontSee('Сравнить и подтвердить');
        $this->postJson($url.'applyLink', ['offer_id' => $offer->id, 'operation' => 'link', 'previous_id' => $old->id, 'product_id' => $new->id])->assertOk();
        $this->assertSame($new->id, $offer->fresh()->product_id);
        $this->assertNull($old->fresh()->supplier_id);
        $this->assertSame($supplier->id, $new->fresh()->supplier_id);

        $this->postJson($url.'applyLink', ['offer_id' => $offer->id, 'operation' => 'unlink', 'previous_id' => $new->id])->assertOk();
        $this->assertNull($offer->fresh()->product_id);
        $this->assertNull($new->fresh()->supplier_id);
    }

    public function test_changed_offer_cannot_be_applied_from_stale_selection(): void
    {
        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'reviewer@example.com', 'name' => 'Reviewer', 'password' => bcrypt('secret'),
        ]), 'moonshine');
        $this->mock(DatabaseBackup::class, fn (MockInterface $backup) => $backup->shouldNotReceive('create'));
        $offer = SupplierOffer::factory()->create(['product_id' => null, 'in_price' => true]);
        $product = Product::query()->create(['name' => 'Товар', 'slug' => 'chosen-product', 'price' => 1000, 'quantity' => 0, 'status' => true]);
        $url = '/admin/method/supplier-offer-index-page/supplier-offer-resource?method=';
        $offer->update(['product_id' => $product->id]);
        $this->postJson($url.'applyLink', ['offer_id' => $offer->id, 'operation' => 'link', 'previous_id' => null, 'product_id' => $product->id])->assertUnprocessable();
        $this->assertSame($product->id, $offer->fresh()->product_id);
    }

    public function test_supplier_offers_can_be_filtered_and_opened_from_supplier_list(): void
    {
        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'admin@example.com', 'name' => 'Admin', 'password' => bcrypt('secret'),
        ]), 'moonshine');
        $supplier = Supplier::factory()->create(['name' => 'Первый']);
        $other = Supplier::factory()->create(['name' => 'Второй']);
        $product = Product::query()->create(['name' => 'Товар сайта', 'slug' => 'test-product', 'sku' => 'SKU-60', 'price' => 1000, 'quantity' => 0, 'status' => true]);
        $offer = SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Активная позиция', 'supplier_code' => 'CODE-123', 'product_id' => $product->id, 'cost' => 900, 'quantity' => 5, 'in_price' => true]);
        SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Старая позиция', 'product_id' => null, 'cost' => 100, 'quantity' => 0, 'in_price' => false]);
        SupplierOffer::factory()->create(['supplier_id' => $other->id, 'name' => 'Другой поставщик', 'product_id' => null, 'quantity' => null, 'in_price' => true]);

        $this->get('/admin')->assertSee('Список и настройки')->assertSee('Предложения')->assertSee('Загрузка прайсов');
        $this->get('/admin/resource/supplier-offer-resource/supplier-offer-index-page')->assertOk()->assertSee('Предложения поставщиков');
        $this->get('/admin/component/supplier-index-page/supplier-resource?_component_name=index-table-supplier-resource')->assertOk()->assertSee('Посмотреть')->assertSee('supplier_id')->assertSee('data-resizable', false);
        $this->get('/admin/component/supplier-offer-index-page/supplier-offer-resource?_component_name=index-table-supplier-offer-resource&sort=supplier_id')
            ->assertOk()->assertSee('data-resizable', false)->assertSeeInOrder(['Другой поставщик', 'Активная позиция'])
            ->assertSee('supplier-offer-index-page/supplier-offer-resource', false)->assertSee('searchProducts', false);
        $this->getJson('/admin/method/supplier-offer-index-page/supplier-offer-resource?method=searchProducts&query=SKU-60')
            ->assertOk()->assertJsonPath('options.0.value', (string) $product->id);
        $this->getJson('/admin/method/supplier-offer-index-page/supplier-offer-resource?method=searchOffers&query=CODE-123')
            ->assertOk()->assertJsonPath('options.0.value', (string) $offer->id);
        $table = fn (array $filter) => $this->get('/admin/component/supplier-offer-index-page/supplier-offer-resource?'.http_build_query(['_component_name' => 'index-table-supplier-offer-resource', 'filter' => $filter]))->assertOk();
        $table([])->assertSee('Не привязан')->assertSee('Товар сайта')->assertSee('В прайсе')->assertSee('Нет в прайсе')
            ->assertSee('Просмотреть предложение')->assertSee('supplier-offer-details-', false)->assertSee('data-wrap-text', false);
        $table(['supplier_id' => $supplier->id])->assertSee('Активная позиция')->assertDontSee('Другой поставщик')->assertSee('Товар сайта');
        $table(['link_status' => 'unlinked'])->assertSee('Старая позиция')->assertDontSee('Активная позиция');
        $table(['price_status' => 'no'])->assertSee('Старая позиция')->assertDontSee('Активная позиция');
        $table(['stock_status' => 'available'])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
        $table(['stock_status' => 'unknown'])->assertSee('Другой поставщик')->assertDontSee('Активная позиция');
        $table(['offer_name' => 'Активная'])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
        $table(['offer_name' => 'Активная позиция · ID '.$offer->id])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
        $table(['offer_name' => 'Не совпадает', 'offer_search_id' => $offer->id])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
        $table(['offer_code' => '123'])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
        $table(['cost' => ['from' => 800, 'to' => 1000]])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
    }

    public function test_product_table_links_to_its_suppliers_and_marks_selected_supplier(): void
    {
        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'suppliers@example.com', 'name' => 'Editor', 'password' => bcrypt('secret'),
        ]), 'moonshine');
        $selected = Supplier::factory()->create(['name' => 'Выбранный поставщик']);
        $other = Supplier::factory()->create(['name' => 'Другой поставщик']);
        $product = Product::query()->create(['name' => 'Аккумулятор', 'slug' => 'battery', 'price' => 1000, 'quantity' => 0, 'status' => true, 'supplier_id' => $selected->id]);
        $another = Product::query()->create(['name' => 'Другой товар', 'slug' => 'other-battery', 'price' => 1000, 'quantity' => 0, 'status' => true]);
        SupplierOffer::factory()->create(['supplier_id' => $selected->id, 'product_id' => $product->id, 'name' => 'Первое предложение']);
        SupplierOffer::factory()->create(['supplier_id' => $selected->id, 'product_id' => $product->id, 'name' => 'Второе предложение']);
        SupplierOffer::factory()->create(['supplier_id' => $other->id, 'product_id' => $product->id, 'name' => 'Старый прайс', 'in_price' => false]);
        SupplierOffer::factory()->create(['supplier_id' => $other->id, 'product_id' => $another->id, 'name' => 'Чужое предложение']);

        $this->get('/admin/component/product-index-page/product-resource?_component_name=index-table-product-resource')
            ->assertOk()->assertSee('Поставщики')->assertSee('site_product_id', false)->assertSee('Посмотреть предложения поставщиков')->assertSee('Выбранный поставщик')->assertSee('Другой поставщик');
        $productTable = fn (int $supplierId) => $this->get('/admin/component/product-index-page/product-resource?'.http_build_query([
            '_component_name' => 'index-table-product-resource', 'filter' => ['offer_supplier_id' => $supplierId],
        ]))->assertOk();
        $productTable($selected->id)->assertSee('Аккумулятор')->assertDontSee('Другой товар');
        $productTable($other->id)->assertSee('Аккумулятор')->assertSee('Другой товар');
        $url = '/admin/component/supplier-offer-index-page/supplier-offer-resource?'.http_build_query([
            '_component_name' => 'index-table-supplier-offer-resource', 'filter' => ['site_product_id' => $product->id],
        ]);
        $this->get($url)->assertOk()->assertSee('Первое предложение')->assertSee('Старый прайс')
            ->assertSee('Выбран для заказа')->assertDontSee('Чужое предложение');
    }
}
