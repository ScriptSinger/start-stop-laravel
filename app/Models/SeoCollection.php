<?php

namespace App\Models;

use App\Models\Concerns\HasHtmlDescription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoCollection extends Model
{
    use HasFactory;
    use HasHtmlDescription;

    protected $fillable = [
        'category_id', 'name', 'slug', 'attribute_value_ids', 'heading', 'meta_title',
        'meta_description', 'description', 'status', 'show_in_catalog', 'indexable',
    ];

    protected $casts = [
        'attribute_value_ids' => 'array',
        'status' => 'boolean',
        'show_in_catalog' => 'boolean',
        'indexable' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Между характеристиками — И, внутри одной — ИЛИ.
     * Потеря значения в справочнике не должна расширять подборку до всего каталога.
     *
     * @return array<int, list<int>>
     */
    public function conditions(): array
    {
        $ids = $this->attribute_value_ids ?? [];
        $values = AttributeValue::query()->whereKey($ids)->get(['id', 'attribute_id']);

        if ($values->isEmpty() || $values->count() !== count($ids)) {
            return [0 => []];
        }

        return $values->groupBy('attribute_id')->map->modelKeys()->all();
    }

    /** @return Builder<Product> */
    public function matchingProducts(): Builder
    {
        return Product::query()->visibleOnStorefront()
            ->inCategoryTree($this->category)
            ->withAttributeValues($this->conditions());
    }
}
