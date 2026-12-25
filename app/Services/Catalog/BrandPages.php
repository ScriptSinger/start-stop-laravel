<?php

namespace App\Services\Catalog;

use App\Models\BrandPage;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Страницы «раздел + производитель» (/category/akkumulyatori/titan).
 *
 * Адрес красивый у любого производителя, у которого в разделе есть товар, —
 * им пользуются люди. В поиск попадают только страницы, где товаров не меньше
 * brand_pages.min_products: меньше — тонкая страница без пользы для поиска,
 * она закрыта noindex и не входит в sitemap. Страницы есть только у разделов
 * из конфига.
 */
class BrandPages
{
    /**
     * Страница существует: раздел из конфига и в нём есть товар производителя.
     */
    public function exists(Category $category, Manufacturer $manufacturer): bool
    {
        return $this->isEnabledFor($category->slug) && $this->productCount($category, $manufacturer) >= 1;
    }

    /**
     * Страница нужна поиску: товаров достаточно, чтобы она была не тонкой.
     */
    public function isIndexable(Category $category, Manufacturer $manufacturer): bool
    {
        return $this->isEnabledFor($category->slug) && $this->productCount($category, $manufacturer) >= $this->minProducts();
    }

    /**
     * Используем уже подсчитанные количества из фильтра исходного раздела.
     *
     * @param  Collection<int, Manufacturer>  $manufacturers
     * @return list<array{title: string, url: string}>
     */
    public function featuredLinks(Category $category, Collection $manufacturers): array
    {
        $slugs = config('shop.brand_pages.featured.'.$category->slug, []);
        if (! $slugs || ! $this->isEnabledFor($category->slug)) {
            return [];
        }

        $bySlug = $manufacturers->keyBy('slug');
        $links = [];
        foreach ($slugs as $slug) {
            $brand = $bySlug->get($slug);
            if ($brand && $brand->count >= $this->minProducts()) {
                $links[] = ['title' => $brand->name, 'url' => route('category.manufacturer', [$category, $brand])];
            }
        }

        return $links;
    }

    /**
     * Свои тексты страницы (H1, мета-теги, описание), если их завели в админке.
     */
    public function content(Category $category, Manufacturer $manufacturer): ?BrandPage
    {
        return BrandPage::query()
            ->where('category_id', $category->id)
            ->where('manufacturer_id', $manufacturer->id)
            ->first();
    }

    /**
     * Адрес производителя в разделе: своя страница, а если её нет (раздел не
     * из списка или нет товаров) — раздел с отбором по производителю.
     */
    public function url(Category $category, Manufacturer $manufacturer): string
    {
        return $this->brandUrl($category->slug, $manufacturer, $this->exists($category, $manufacturer));
    }

    /**
     * Для пары из выборки видимых товаров: наличие товара уже проверено запросом.
     */
    public function urlForAvailableBrand(string $categorySlug, Manufacturer $manufacturer): string
    {
        return $this->brandUrl($categorySlug, $manufacturer, $this->isEnabledFor($categorySlug));
    }

    private function brandUrl(string $categorySlug, Manufacturer $manufacturer, bool $hasPage): string
    {
        return $hasPage
            ? route('category.manufacturer', [$categorySlug, $manufacturer])
            : route('category.show', ['category' => $categorySlug, 'manufacturer' => [$manufacturer->id]]);
    }

    /**
     * Производители раздела, у которых есть страница, по алфавиту.
     *
     * @return Collection<int, Manufacturer>
     */
    public function manufacturers(Category $category): Collection
    {
        $ids = $this->changedAtByManufacturer($category, 1)->keys();

        return Manufacturer::query()->whereIn('id', $ids)->orderBy('name')->get();
    }

    /**
     * Индексируемые страницы производителей для sitemap: раздел, производитель
     * и дата последнего изменения их товаров.
     *
     * @return Collection<int, array{category: Category, manufacturer: Manufacturer, changed_at: ?Carbon}>
     */
    public function pages(): Collection
    {
        $categories = Category::query()
            ->where('status', true)
            ->whereIn('slug', config('shop.brand_pages.category_slugs'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $categories->flatMap(function (Category $category): Collection {
            $changedAt = $this->changedAtByManufacturer($category, $this->minProducts());
            $manufacturers = Manufacturer::query()->whereIn('id', $changedAt->keys())->orderBy('name')->get();

            return $manufacturers->map(fn (Manufacturer $manufacturer): array => [
                'category' => $category,
                'manufacturer' => $manufacturer,
                'changed_at' => $changedAt->get($manufacturer->id),
            ]);
        })->values();
    }

    private function isEnabledFor(string $categorySlug): bool
    {
        return in_array($categorySlug, config('shop.brand_pages.category_slugs'), true);
    }

    private function minProducts(): int
    {
        return (int) config('shop.brand_pages.min_products');
    }

    private function productCount(Category $category, Manufacturer $manufacturer): int
    {
        return Product::query()
            ->visibleOnStorefront()
            ->where('manufacturer_id', $manufacturer->id)
            ->inCategoryTree($category)
            ->count();
    }

    /**
     * id производителя → дата изменения его свежего товара в разделе, только
     * для тех, у кого товаров не меньше $minProducts.
     *
     * @return Collection<int, ?Carbon>
     */
    private function changedAtByManufacturer(Category $category, int $minProducts): Collection
    {
        if (! $this->isEnabledFor($category->slug)) {
            return collect();
        }

        return Product::query()
            ->visibleOnStorefront()
            ->whereNotNull('manufacturer_id')
            ->inCategoryTree($category)
            ->groupBy('manufacturer_id')
            ->havingRaw('count(*) >= ?', [$minProducts])
            ->select('manufacturer_id', DB::raw('max(updated_at) as changed_at'))
            ->get()
            ->mapWithKeys(fn (Product $row): array => [$row->manufacturer_id => $row->changed_at === null ? null : Carbon::parse($row->changed_at)]);
    }
}
