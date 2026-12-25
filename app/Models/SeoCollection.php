<?php

namespace App\Models;

use App\Models\Concerns\HasHtmlDescription;
use App\Services\Catalog\CatalogFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoCollection extends Model
{
    use HasFactory;
    use HasHtmlDescription;

    protected $fillable = [
        'category_id', 'name', 'slug', 'attribute_value_ids', 'case_type_ids', 'heading', 'meta_title',
        'meta_description', 'description', 'status', 'show_in_catalog', 'indexable',
    ];

    protected $casts = [
        'attribute_value_ids' => 'array',
        'case_type_ids' => 'array',
        'status' => 'boolean',
        'show_in_catalog' => 'boolean',
        'indexable' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Корпус и характеристики действуют одновременно. При потере условия
     * подборка должна опустеть, а не расшириться до всего каталога.
     */
    public function conditions(): CatalogFilter
    {
        $ids = $this->attribute_value_ids ?? [];
        $caseTypeIds = array_map('intval', $this->case_type_ids ?? []);
        $values = $ids === [] ? collect() : AttributeValue::query()->whereKey($ids)->get(['id', 'attribute_id']);

        if (($ids === [] && $caseTypeIds === [])
            || $values->count() !== count($ids)
            || ($caseTypeIds !== [] && TradeInType::query()->active()->whereKey($caseTypeIds)->count() !== count($caseTypeIds))) {
            return new CatalogFilter(attributeValueIds: [0 => []]);
        }

        return new CatalogFilter(
            attributeValueIds: $values->groupBy('attribute_id')->map->modelKeys()->all(),
            caseTypeIds: $caseTypeIds,
        );
    }

    /** @return Builder<Product> */
    public function matchingProducts(): Builder
    {
        return Product::query()->visibleOnStorefront()
            ->inCategoryTree($this->category)
            ->catalogFilter($this->conditions());
    }
}
