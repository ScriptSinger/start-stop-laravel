<?php

namespace Tests\Feature;

use App\Http\Resources\CatalogProductResource;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\BatteryFitment;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ServiceOffer;
use App\Models\TradeInType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.chat_crm.token_hash' => hash('sha256', 'pilot')]);
        $this->withToken('pilot');
    }

    public function test_private_read_only_api_can_be_revoked(): void
    {
        $url = '/api/v1/products?query=60';
        $this->withToken('wrong')->getJson($url)->assertUnauthorized();
        $this->withToken('pilot')->getJson($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->postJson($url)->assertMethodNotAllowed();
        config(['services.chat_crm.token_hash' => null]);
        $this->getJson($url)->assertUnauthorized();
        $this->getJson('/api/v1/products/1')->assertUnauthorized();
    }

    public function test_request_limit(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/products?query=60')->assertOk();
        }
        $this->getJson('/api/v1/products?query=60')->assertTooManyRequests();
    }

    public function test_search_by_sku_code_brand_and_model_only_returns_visible_products(): void
    {
        $brand = Manufacturer::query()->create(['name' => 'АКОМ', 'slug' => 'akom']);
        $product = $this->product(['name' => 'EFB 60', 'manufacturer_id' => $brand->id, 'sku' => 'ABC-60', 'code' => 'L2R']);
        $hidden = $this->product(['name' => 'АКОМ EFB 60', 'status' => false]);
        $free = $this->product(['name' => 'АКОМ EFB 60', 'price' => 0]);

        foreach (['ABC-60', 'L2R', 'АКОМ', 'АКОМ 60', 'EFB 60'] as $term) {
            $this->getJson('/api/v1/products?query='.urlencode($term))->assertOk()->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $product->id)->assertJsonPath('data.0.url', route('product.show', $product))
                ->assertJsonPath('data.0.specifications', [])->assertJsonMissingPath('data.0.supplier_price')
                ->assertJsonMissingPath('data.0.supplier_quantity');
        }
        $this->getJson('/api/v1/products/'.$hidden->id)->assertNotFound();
        $this->getJson('/api/v1/products/'.$free->id)->assertNotFound();
        $this->getJson('/api/v1/products?query=%25%25')->assertUnprocessable();
    }

    public function test_search_finds_both_spellings_of_akom_and_keeps_capacity_filter(): void
    {
        $latin = $this->product(['name' => 'AKOM 60 Ah низкий О.П.']);
        $cyrillic = $this->product(['name' => 'АКОМ 60 Ah О.П.']);
        $this->product(['name' => 'АКОМ 100 Ah П.П.']);
        $this->product(['name' => 'SARMA 60 Ah О.П.']);

        foreach (['Аком 60', 'АКОМ 60', 'AKOM 60', 'akom 60'] as $term) {
            $this->getJson('/api/v1/products?query='.urlencode($term))->assertOk()->assertJsonCount(2, 'data')
                ->assertJsonFragment(['id' => $latin->id])->assertJsonFragment(['id' => $cyrillic->id]);
        }
    }

    public function test_storefront_prices_and_availability_with_and_without_exchange(): void
    {
        $type = TradeInType::factory()->create(['amount' => 1500]);
        $product = $this->product(['name' => 'SARMA power EFB 60Ah', 'trade_in_type_id' => $type->id, 'quantity' => 2]);
        $url = '/api/v1/products/'.$product->id;
        $this->getJson($url)->assertOk()->assertJsonPath('data.availability', 'in_stock')->assertJsonPath('data.quantity', 2)
            ->assertJsonPath('data.price', 9500)->assertJsonPath('data.trade_in.total', 8000)
            ->assertJsonPath('data.trade_in.discount', 1500)->assertJsonPath('data.currency', 'RUB');

        $type->update(['amount' => 700]);
        $product->update(['name' => 'XTREME EFB 59Ah', 'quantity' => 0, 'supplier_quantity' => 8, 'supplier_price' => 8100]);
        $this->getJson($url)->assertJsonPath('data.availability', 'on_order')->assertJsonPath('data.quantity', 0)
            ->assertJsonPath('data.expected_date', null)->assertJsonPath('data.price', 8100)->assertJsonPath('data.trade_in.total', 7400);

        $product->update(['special_price' => 7800]);
        $this->getJson($url)->assertJsonPath('data.special', true)->assertJsonPath('data.price', 7800)
            ->assertJsonPath('data.trade_in.total', 7100);
        $type->update(['is_active' => false]);
        $this->getJson($url)->assertJsonPath('data.trade_in', null);

        $type->update(['is_active' => true]);
        $product->update(['name' => 'АКОМ 100Ah', 'special_price' => null, 'supplier_quantity' => 0, 'price' => 15700]);
        $this->getJson($url)->assertJsonPath('data.availability', 'out_of_stock')->assertJsonPath('data.price', 15700)
            ->assertJsonPath('data.quantity', 0)->assertJsonPath('data.trade_in', null);
        $product->quantity = null;
        $resource = (new CatalogProductResource($product))->resolve();
        $this->assertSame('unknown', $resource['availability']);
        $this->assertNull($resource['quantity']);
    }

    public function test_selection_requires_engine_and_excludes_incompatible_and_over_budget_products(): void
    {
        $category = Category::query()->forceCreate(['id' => 1, 'name' => 'АКБ', 'slug' => 'batteries']);
        $attribute = Attribute::query()->forceCreate(['id' => 13, 'name' => 'Полярность']);
        foreach (['Обратная', 'Прямая'] as $index => $polarity) {
            BatteryFitment::query()->create(['brand' => 'Kia', 'model' => 'Rio', 'generation' => 'IV', 'engine' => '1.'.$index, 'polarity' => $polarity]);
            $value = AttributeValue::query()->create(['attribute_id' => $attribute->id, 'value' => $polarity]);
            $product = $this->product(['name' => $polarity, 'quantity' => 1]);
            $product->categories()->attach($category);
            $product->attributeValues()->attach($value);
        }
        $url = '/api/v1/batteries?brand=Kia&model=Rio';
        $this->getJson($url)->assertJsonPath('missing', 'generation');
        $url .= '&generation=IV';
        $this->getJson($url)->assertJsonPath('missing', 'engine')->assertJsonCount(2, 'options')->assertJsonCount(0, 'data');
        $this->getJson($url.'&engine=1.0')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Обратная');
        $this->getJson($url.'&engine=1.0&budget=9000')->assertJsonCount(0, 'data');
    }

    public function test_services_only_share_active_zones(): void
    {
        $installation = ServiceOffer::query()->where('slug', 'installation')->firstOrFail();
        $hidden = DeliveryZone::factory()->inactive()->create();
        $zone = DeliveryZone::factory()->priced(200)->create();
        $this->getJson('/api/v1/services')->assertOk()->assertJsonMissing(['name' => $hidden->name])
            ->assertJsonPath('data.installation.terms', $installation->priceLabel())
            ->assertJsonPath('data.address', config('shop.address'))->assertJsonFragment(['name' => $zone->name, 'price' => 200]);
        $installation->update(['is_active' => false]);
        $this->getJson('/api/v1/services')->assertOk()->assertJsonPath('data.installation', null);
    }

    /** @param array<string, mixed> $values */
    private function product(array $values): Product
    {
        return Product::query()->create($values + ['name' => 'АКБ', 'slug' => fake()->uuid(), 'price' => 9500]);
    }
}
