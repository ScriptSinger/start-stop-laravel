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
        $offer = SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'product_id' => $old->id, 'cost' => 1000, 'quantity' => 5, 'in_price' => true]);
        $url = '/admin/method/supplier-offer-index-page/supplier-offer-resource?method=';

        $this->postJson($url.'stageLink', ['offer_id' => $offer->id, 'product_id' => $new->id])->assertOk();
        $this->assertSame($old->id, $offer->fresh()->product_id);
        $this->get('/admin/component/supplier-offer-index-page/supplier-offer-resource?_component_name=index-table-supplier-offer-resource')
            ->assertSee('Выбрано: Новый товар')->assertSee('Подтвердить');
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
        $product = Product::query()->create(['name' => 'Товар сайта', 'slug' => 'test-product', 'price' => 1000, 'quantity' => 0, 'status' => true]);
        SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Активная позиция', 'product_id' => $product->id, 'quantity' => 5, 'in_price' => true]);
        SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Старая позиция', 'product_id' => null, 'quantity' => 0, 'in_price' => false]);
        SupplierOffer::factory()->create(['supplier_id' => $other->id, 'name' => 'Другой поставщик', 'product_id' => null, 'quantity' => null, 'in_price' => true]);

        $this->get('/admin')->assertSee('Предложения поставщиков')->assertSee('Загрузка прайсов');
        $this->get('/admin/resource/supplier-offer-resource/supplier-offer-index-page')->assertOk()->assertSee('Предложения поставщиков');
        $this->get('/admin/component/supplier-index-page/supplier-resource?_component_name=index-table-supplier-resource')->assertOk()->assertSee('Посмотреть')->assertSee('supplier_id')->assertSee('data-resizable', false);
        $this->get('/admin/component/supplier-offer-index-page/supplier-offer-resource?_component_name=index-table-supplier-offer-resource&sort=supplier_id')
            ->assertOk()->assertSee('data-resizable', false)->assertSeeInOrder(['Другой поставщик', 'Активная позиция']);
        $table = fn (array $filter) => $this->get('/admin/component/supplier-offer-index-page/supplier-offer-resource?'.http_build_query(['_component_name' => 'index-table-supplier-offer-resource', 'filter' => $filter]))->assertOk();
        $table([])->assertSee('Не привязан')->assertSee('Товар сайта')->assertSee('В прайсе')->assertSee('Нет в прайсе');
        $table(['supplier_id' => $supplier->id])->assertSee('Активная позиция')->assertDontSee('Другой поставщик')->assertSee('Товар сайта');
        $table(['link_status' => 'unlinked'])->assertSee('Старая позиция')->assertDontSee('Активная позиция');
        $table(['price_status' => 'no'])->assertSee('Старая позиция')->assertDontSee('Активная позиция');
        $table(['stock_status' => 'available'])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
        $table(['stock_status' => 'unknown'])->assertSee('Другой поставщик')->assertDontSee('Активная позиция');
    }
}
