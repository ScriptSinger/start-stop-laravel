<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;
use Tests\TestCase;

class SupplierOfferAdminTest extends TestCase
{
    use RefreshDatabase;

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
        $table(['supplier_id' => $supplier->id])->assertSee('Активная позиция')->assertDontSee('Другой поставщик')->assertSee('Товар сайта');
        $table(['link_status' => 'unlinked'])->assertSee('Старая позиция')->assertDontSee('Активная позиция');
        $table(['price_status' => 'no'])->assertSee('Старая позиция')->assertDontSee('Активная позиция');
        $table(['stock_status' => 'available'])->assertSee('Активная позиция')->assertDontSee('Старая позиция');
        $table(['stock_status' => 'unknown'])->assertSee('Другой поставщик')->assertDontSee('Активная позиция');
    }
}
