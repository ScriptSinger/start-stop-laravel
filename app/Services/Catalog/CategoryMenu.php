<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\SeoCollection;
use Illuminate\Support\Collection;

/**
 * Меню категорий в шапке (как menu1 в UniShop2): разделы с иконками и
 * выпадающий второй уровень.
 *
 * Второй уровень — подкатегории раздела, а если их нет — производители его
 * товаров. На старом сайте бренды АКБ были подкатегориями («Аккумуляторы →
 * TITAN»); у нас это производители, поэтому ссылка ведёт на раздел с
 * фильтром ?manufacturer[]=…
 */
class CategoryMenu
{
    public function __construct(private readonly BrandPages $brandPages) {}

    /** Меньше двух производителей — выпадающий список не нужен. */
    private const MIN_MANUFACTURERS = 2;

    /**
     * @return Collection<int, array{category: Category, children: list<array{title: string, url: string}>}>
     */
    public function items(): Collection
    {
        $roots = Category::query()
            ->whereNull('parent_id')
            ->where('status', true)
            ->with(['children' => fn ($query) => $query->where('status', true)->orderBy('sort_order')->orderBy('name')])
            // Как в OpenCart: при равном sort_order — по названию.
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $manufacturers = $this->manufacturersByCategory($roots->modelKeys());

        return $roots->map(fn (Category $category): array => [
            'category' => $category,
            'children' => $this->buildLinks($category, $manufacturers->get($category->id, collect())),
        ]);
    }

    /** @return list<array{title: string, url: string}> */
    public function collectionLinks(Category $category): array
    {
        if (! $category->status) {
            return [];
        }

        return $category->seoCollections()
            ->where('status', true)->where('show_in_catalog', true)
            ->orderBy('name')->get()
            ->filter(fn (SeoCollection $item): bool => $item->setRelation('category', $category)->matchingProducts()->exists())
            ->map(fn (SeoCollection $item): array => [
                'title' => $item->name,
                'url' => route('category.collection', [$category, $item]),
            ])
            ->values()->all();
    }

    /**
     * Плитки подразделов на странице раздела. Производителей здесь нет —
     * они уже есть в фильтре («Производитель»).
     *
     * @return list<array{title: string, url: string}>
     */
    public function subcategoryLinks(Category $category): array
    {
        return $category->children()
            ->where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $child): array => ['title' => $child->name, 'url' => route('category.show', $child)])
            ->all();
    }

    /**
     * Подкатегории раздела, а если их нет — его производители (от двух).
     *
     * Производитель с индексируемой страницей ведёт на неё, остальные — на
     * раздел с фильтром.
     *
     * @param  Collection<int, object{id: int, name: string, slug: string}>  $manufacturers
     * @return list<array{title: string, url: string}>
     */
    private function buildLinks(Category $category, Collection $manufacturers): array
    {
        if ($category->children->isNotEmpty()) {
            return $category->children->map(fn (Category $child): array => [
                'title' => $child->name,
                'url' => route('category.show', $child),
            ])->all();
        }

        if ($manufacturers->count() < self::MIN_MANUFACTURERS) {
            return [];
        }

        $brandPages = $this->brandPages->manufacturers($category)->keyBy('id');

        return $manufacturers->map(fn (object $manufacturer): array => [
            'title' => $manufacturer->name,
            'url' => $brandPages->has($manufacturer->id)
                ? route('category.manufacturer', [$category, $brandPages->get($manufacturer->id)])
                : route('category.show', ['category' => $category, 'manufacturer' => [$manufacturer->id]]),
        ])->values()->all();
    }

    /**
     * Производители активных товаров по разделам — одним запросом.
     *
     * @param  list<int>  $categoryIds
     * @return Collection<int, Collection<int, object{id: int, name: string, slug: string, category_id: int}>>
     */
    private function manufacturersByCategory(array $categoryIds): Collection
    {
        return Product::query()
            ->visibleOnStorefront()
            ->join('category_product', 'category_product.product_id', '=', 'products.id')
            ->toBase()
            ->join('manufacturers', 'manufacturers.id', '=', 'products.manufacturer_id')
            ->whereIn('category_product.category_id', $categoryIds)
            ->distinct()
            ->orderBy('manufacturers.name')
            ->get(['category_product.category_id', 'manufacturers.id', 'manufacturers.name', 'manufacturers.slug'])
            ->groupBy('category_id');
    }
}
