<?php

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSpecificationValuesTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_dimensions_keep_case_codes_and_existing_units(): void
    {
        $dimensions = new AttributeValue(['attribute_id' => config('shop.battery_fitment.attributes.dimensions')]);

        foreach ([
            '187 x 127 x 227' => '187 x 127 x 227 мм',
            'Евро L2 (242 × 175 × 190)' => 'Евро L2 (242 × 175 × 190 мм)',
            'Евро L2 (242 × 175 × 190 мм)' => 'Евро L2 (242 × 175 × 190 мм)',
            'Груз B' => 'Груз B',
        ] as $raw => $expected) {
            $dimensions->value = $raw;
            $this->assertSame($expected, $dimensions->catalogCardValue());
        }
    }

    public function test_technology_values_are_displayed_separately_and_calcium_silver_supersedes_calcium(): void
    {
        $technology = new Attribute(['name' => 'Технология']);
        $technology->id = config('shop.catalog.technology_attribute_id');
        $technology->save();
        $calcium = $technology->values()->create(['value' => 'Ca']);
        $lead = $technology->values()->create(['value' => 'Pb']);
        $silver = $technology->values()->create(['value' => 'Ca+Ag']);
        $product = Product::query()->create(['name' => 'Test battery', 'slug' => 'test-battery', 'price' => 8300, 'status' => true]);
        $product->attributeValues()->attach([$calcium->id, $lead->id]);

        $html = $this->get(route('product.show', $product))->assertOk()->getContent();
        $this->assertStringContainsString('spec-value--technology">Ca</span>', $html);
        $this->assertStringContainsString('spec-value--technology">Pb</span>', $html);
        $this->assertDoesNotMatchRegularExpression('~spec-value--technology\">Ca</span>\\s*,~u', $html);

        $product->attributeValues()->detach($lead->id);
        $product->attributeValues()->attach($silver->id);
        $html = $this->get(route('product.show', $product))->assertOk()->getContent();
        $this->assertStringContainsString('spec-value--technology">Ca+Ag</span>', $html);
        $this->assertStringNotContainsString('spec-value--technology">Ca</span>', $html);
        $this->assertCount(2, $product->fresh()->attributeValues);
    }

    public function test_several_values_of_one_specification_stay_in_one_block_on_product_page(): void
    {
        $technology = Attribute::query()->create(['name' => 'Технология']);
        $calcium = $technology->values()->create(['value' => 'Ca']);
        $lead = $technology->values()->create(['value' => 'Pb']);

        $product = Product::query()->create(['name' => 'AKOM 65 Ah', 'slug' => 'akom-65-ah', 'price' => 8300, 'status' => true]);
        $product->attributeValues()->attach([$calcium->id, $lead->id]);

        $html = $this->get(route('product.show', $product))->assertOk()->getContent();

        $this->assertStringNotContainsString('href="#tab-specification"', $html);
        $this->assertStringContainsString('id="tab-specification" class="product-page__short-attribute', $html);
        $this->assertStringNotContainsString('role="tab" aria-controls="tab-specification"', $html);
        $this->assertStringContainsString('id="label-pickup"', $html);
        $this->assertLessThan(strpos($html, 'id="label-warranty"'), strpos($html, 'id="label-pickup"'));

        $this->assertMatchesRegularExpression(
            '~product-data__item-div"><span>\s*Ca,\s*Pb\s*</span></div>~u',
            $html,
            'Значения характеристики должны идти в одном блоке, иначе запятая уезжает на отдельную строку сетки.'
        );
    }
}
