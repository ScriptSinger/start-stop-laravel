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
        $this->mock(DatabaseBackup::class, fn (MockInterface $backup) => $backup->shouldReceive('create')->twice()->andReturn('backup.sql.gz'));
        $supplier = Supplier::factory()->create(['is_active' => true, 'ignore_quantity' => true, 'markup_percent' => 20]);
        $old = Product::query()->create(['name' => 'Старый товар', 'slug' => 'old-product', 'price' => 1000, 'quantity' => 0, 'status' => true, 'supplier_id' => $supplier->id, 'supplier_price' => 1200, 'supplier_quantity' => 5]);
        $new = Product::query()->create(['name' => 'Новый товар', 'slug' => 'new-product', 'price' => 1000, 'quantity' => 0, 'status' => true]);
        $offer = SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Позиция поставщика', 'product_id' => $old->id, 'cost' => 1000, 'quantity' => 5, 'in_price' => true]);
        $url = '/admin/method/supplier-offer-index-page/supplier-offer-resource?method=';
        $tableUrl = '/admin/component/supplier-offer-index-page/supplier-offer-resource?_component_name=index-table-supplier-offer-resource';
        $html = $this->get($tableUrl)->assertOk()->getContent();
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $unlink = (new \DOMXPath($document))->query('//a[contains(@href, "method=stageUnlink")]');
        $this->assertSame('post', $unlink->item(0)->getAttribute('data-async-method'));

        $this->withHeader('referer', 'http://localhost/admin/resource/supplier-offer-resource/supplier-offer-index-page?filter%5Blink_status%5D=unlinked')
            ->postJson($url.'stageLink', ['offer_id' => $offer->id, 'product_id' => $new->id])->assertOk();
        $this->assertSame($old->id, $offer->fresh()->product_id);
        $this->assertSame(['filter' => ['link_status' => 'unlinked']], session('supplier_offer_links.'.$offer->id.'.return_query'));
        $openedReview = $this->get($tableUrl.'&review_offer='.$offer->id)->assertOk()->getContent();
        $openedDocument = new \DOMDocument;
        @$openedDocument->loadHTML($openedReview);
        $openModals = (new \DOMXPath($openedDocument))->query('//div[contains(@x-data, "modal(")]');
        $this->assertStringContainsString("'1'", trim(explode(',', $openModals->item(0)->getAttribute('x-data'))[0]));
        $review = $this->get($tableUrl)
            ->assertSee('Сравнить и подтвердить')->assertSee('Позиция поставщика')->assertSee('Старый товар')->assertSee('Новый товар')->assertSee('Подтвердить')
            ->assertSee('Закупочная цена')->assertSee('1 000 ₽')->assertSee('Остаток поставщика')->assertSee('5 шт.')->assertSee('Последний прайс')->assertSee('Текущая цена на сайте');
        $document = new \DOMDocument;
        @$document->loadHTML($review->getContent());
        $cancel = (new \DOMXPath($document))->query('//a[contains(@href, "method=cancelLink")]');
        $this->assertSame('post', $cancel->item(0)->getAttribute('data-async-method'));
        $this->postJson($url.'cancelLink', ['offer_id' => $offer->id])->assertOk();
        $this->assertSame($old->id, $offer->fresh()->product_id);
        $this->postJson($url.'stageLink', ['offer_id' => $offer->id, 'product_id' => $new->id])->assertOk();
        $this->postJson($url.'applyLink', ['offer_id' => $offer->id])->assertOk();
        $this->assertSame($new->id, $offer->fresh()->product_id);
        $this->assertNull($old->fresh()->supplier_id);
        $this->assertSame($supplier->id, $new->fresh()->supplier_id);

        $this->postJson($url.'stageUnlink', ['offer_id' => $offer->id])->assertOk();
        $this->postJson($url.'applyLink', ['offer_id' => $offer->id])->assertOk();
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
        $this->postJson($url.'stageLink', ['offer_id' => $offer->id, 'product_id' => $product->id])->assertOk();
        $offer->update(['in_price' => false]);
        $this->postJson($url.'applyLink', ['offer_id' => $offer->id])->assertUnprocessable();
        $this->assertNull($offer->fresh()->product_id);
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
        SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Активная позиция', 'supplier_code' => 'CODE-123', 'product_id' => $product->id, 'cost' => 900, 'quantity' => 5, 'in_price' => true]);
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
        $table = fn (array $filter) => $this->get('/admin/component/supplier-offer-index-page/supplier-offer-resource?'.http_build_query(['_component_name' => 'index-table-supplier-offer-resource', 'filter' => $filter]))->assertOk();
        $table([])->assertSee('Не привязан')->assertSee('Товар сайта')->assertSee('В прайсе')->assertSee('Нет в прайсе')
            ->assertSee('Просмотреть предложение')->assertSee('supplier-offer-details-', false)->assertSee('data-wrap-text', false);
        $table(['supplier_id' => $supplier->id])->assertSee('Активная позиция')->assertDontSee('Другой поставщик')->assertSee('Товар сайта');
        $table(['link_status' => 'unlinked'])->assertSee('Старая позиция')->assertDontSee('Активная позиция');
        $table(['price_status' => 'no'])->assertSee('Старая позиция')->assertDontSee('Активная позиция');
        $table(['stock_status' => 'available'])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
        $table(['stock_status' => 'unknown'])->assertSee('Другой поставщик')->assertDontSee('Активная позиция');
        $table(['offer_name' => 'Активная'])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
        $table(['offer_code' => '123'])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
        $table(['cost' => ['from' => 800, 'to' => 1000]])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
    }
}
