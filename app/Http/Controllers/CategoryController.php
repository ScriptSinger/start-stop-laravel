<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogFilterRequest;
use App\Models\BrandPage;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\SeoCollection;
use App\Services\Catalog\BrandPages;
use App\Services\Catalog\CatalogFacets;
use App\Services\Catalog\CatalogFilter;
use App\Services\Catalog\CategoryMenu;
use App\Services\Catalog\GuideLocator;
use App\Services\Catalog\StockSummary;
use App\Services\Seo\BreadcrumbsSeo;
use App\Services\Seo\TrackingParams;
use Artesaos\SEOTools\Facades\SEOMeta;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /** Сколько товаров в списке считается коротким и сколько ссылок «Смотрите также» показываем. */
    private const SEE_ALSO_MAX_PRODUCTS = 8;

    private const SEE_ALSO_LIMIT = 12;

    public function __construct(private readonly StockSummary $stockSummary) {}

    public function show(CatalogFilterRequest $request, Category $category, BrandPages $brandPages, CategoryMenu $categoryMenu, BreadcrumbsSeo $breadcrumbs, GuideLocator $guides, ?SeoCollection $seoCollection = null): View|RedirectResponse
    {
        if ($seoCollection === null && ($brandPage = $this->brandPageRedirect($request, $category, $brandPages)) !== null) {
            return $brandPage;
        }

        return $this->page($request, $category, null, $brandPages, $categoryMenu, $breadcrumbs, $guides, $seoCollection);
    }

    /**
     * Фильтр из одного производителя без других условий — та же выборка, что
     * страница производителя: ведём на неё 301-м, чтобы в индексе был один адрес.
     * Остальные параметры (сортировка, номер страницы, метки рекламы utm_*, yclid) переносятся.
     */
    private function brandPageRedirect(CatalogFilterRequest $request, Category $category, BrandPages $brandPages): ?RedirectResponse
    {
        $filter = $request->toFilter();

        if (count($filter->manufacturerIds) !== 1 || $filter->withManufacturers([])->isActive()) {
            return null;
        }

        $manufacturer = Manufacturer::query()->find($filter->manufacturerIds[0]);

        if ($manufacturer === null || ! $brandPages->exists($category, $manufacturer)) {
            return null;
        }

        return redirect()->route('category.manufacturer', [$category, $manufacturer, ...$request->only(['sort', 'limit', 'page']), ...TrackingParams::from($request)], 301);
    }

    /**
     * Страница «раздел + производитель»: бренд задан адресом, остальные
     * условия фильтра работают поверх него. Нет страницы у раздела или
     * у бренда мало товаров — 404, как у любого несуществующего адреса.
     */
    public function manufacturer(CatalogFilterRequest $request, Category $category, Manufacturer $manufacturer, BrandPages $brandPages, CategoryMenu $categoryMenu, BreadcrumbsSeo $breadcrumbs, GuideLocator $guides): View
    {
        abort_unless($brandPages->exists($category, $manufacturer), 404);

        return $this->page($request, $category, $manufacturer, $brandPages, $categoryMenu, $breadcrumbs, $guides);
    }

    private function page(CatalogFilterRequest $request, Category $category, ?Manufacturer $manufacturer, BrandPages $brandPages, CategoryMenu $categoryMenu, BreadcrumbsSeo $breadcrumbs, GuideLocator $guides, ?SeoCollection $seoCollection = null): View
    {
        $conditions = $this->conditions($category, $seoCollection);
        $facets = new CatalogFacets($conditions);

        $filter = $manufacturer === null ? $request->toFilter() : $request->toFilter()->withManufacturers([$manufacturer->id]);
        $priceBounds = $facets->priceBounds($category);

        $listing = $this->filteredProducts($category, $filter, $conditions);
        $stock = $category->slug === 'akkumulyatori' ? $this->stockSummary->listing($listing->toBase()) : null;

        $products = $listing
            ->withCardData()
            ->sortedBy($request->sort(), $request->hasChosenSort())
            ->paginate($request->perPage(), total: $stock['total'] ?? null)
            ->withQueryString();

        abort_if(! $request->toFilter()->isActive() && $products->currentPage() > $products->lastPage(), 404);

        $brandPage = $manufacturer === null ? null : $brandPages->content($category, $manufacturer);
        $manufacturerFacet = $facets->manufacturers($category, $filter);
        $isCategoryStart = ! $manufacturer && ! $seoCollection && $products->onFirstPage() && ! $filter->isActive();

        $this->describe($category, $manufacturer, $brandPage, $filter, $products, $breadcrumbs, $brandPages, $seoCollection);

        return view('category', [
            'category' => $category,
            'manufacturer' => $manufacturer,
            'brandPage' => $brandPage,
            'seoCollection' => $seoCollection,
            'filterUrl' => $seoCollection ? route('category.collection', [$category, $seoCollection]) : route('category.show', $category),
            'countUrl' => $seoCollection ? route('category.collection.count', [$category, $seoCollection]) : route('category.count', $category),
            'popularCollections' => $manufacturer || $seoCollection ? [] : $categoryMenu->collectionLinks($category),
            'isCategoryStart' => $isCategoryStart,
            'featuredBrands' => $isCategoryStart ? $brandPages->featuredLinks($category, $manufacturerFacet) : [],
            'categoryLinks' => $categoryMenu->subcategoryLinks($category),
            'seeAlso' => $this->seeAlso($category, $manufacturer, $products, $brandPages),
            'guide' => $guides->forCategory($category),
            'products' => $products,
            'stock' => $stock,
            'filter' => $filter,
            'sort' => $request->sort(),
            'perPage' => $request->perPage(),
            'manufacturerFacet' => $manufacturerFacet,
            'caseTypeFacet' => $facets->caseTypes($category, $filter),
            'attributeFacets' => $facets->attributes($category, $filter),
            // Границы шкалы цены — целыми рублями, наружу.
            'priceMin' => (int) floor($priceBounds['min']),
            'priceMax' => (int) ceil($priceBounds['max']),
        ]);
    }

    /**
     * Ссылки «Смотрите также» под коротким списком, чтобы страница не обрывалась:
     * у страницы производителя — другие производители раздела, у раздела — соседние
     * разделы. Под длинным списком не нужны.
     *
     * @param  LengthAwarePaginator<int, Product>  $products
     * @return list<array{title: string, url: string}>
     */
    private function seeAlso(Category $category, ?Manufacturer $manufacturer, LengthAwarePaginator $products, BrandPages $brandPages): array
    {
        if ($products->total() > self::SEE_ALSO_MAX_PRODUCTS) {
            return [];
        }

        if ($manufacturer !== null) {
            return $brandPages->manufacturers($category)
                ->reject(fn (Manufacturer $other): bool => $other->is($manufacturer))
                ->take(self::SEE_ALSO_LIMIT)
                ->map(fn (Manufacturer $other): array => ['title' => $other->name, 'url' => $brandPages->url($category, $other)])
                ->values()
                ->all();
        }

        if ($category->parent_id === null) {
            return [];
        }

        return Category::query()
            ->where('parent_id', $category->parent_id)
            ->where('status', true)
            ->whereKeyNot($category->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(self::SEE_ALSO_LIMIT)
            ->get()
            ->map(fn (Category $sibling): array => ['title' => $sibling->name, 'url' => route('category.show', $sibling)])
            ->all();
    }

    /**
     * Число товаров раздела с выбранным фильтром: на телефоне фильтр
     * применяется кнопкой «Показать N товаров», а не каждой галочкой.
     */
    public function count(CatalogFilterRequest $request, Category $category, ?SeoCollection $seoCollection = null): JsonResponse
    {
        return response()->json([
            'count' => $this->filteredProducts($category, $request->toFilter(), $this->conditions($category, $seoCollection))->count(),
        ]);
    }

    /**
     * Сортировка, цена и наличие — варианты страницы категории (или страницы
     * производителя в ней): canonical ведёт на неё саму. Страницы пагинации —
     * самостоятельные, со ссылками prev/next без фильтров.
     *
     * Отбор по производителю, типу корпуса или характеристике — страница
     * для людей, а не для поиска: noindex, follow, а canonical на ближайшую
     * индексируемую страницу (производитель со своей страницей — она, иначе раздел).
     */
    private function describe(Category $category, ?Manufacturer $manufacturer, ?BrandPage $brandPage, CatalogFilter $filter, LengthAwarePaginator $products, BreadcrumbsSeo $breadcrumbs, BrandPages $brandPages, ?SeoCollection $seoCollection): void
    {
        $page = $products->currentPage();
        $content = $manufacturer ? $brandPage : ($seoCollection ?? $category);
        $name = $manufacturer ? "{$category->name} {$manufacturer->name}" : $content->name;
        $ownTitle = $content?->meta_title;
        $title = $ownTitle ?: ($manufacturer ? $name.' — купить в Уфе' : $name);

        SEOTools::setTitle($page > 1 ? "{$title} — страница {$page}" : $title, appendDefault: ! $ownTitle);
        SEOTools::setDescription($content?->meta_description ?: "{$name} — купить в Уфе в магазине ".config('shop.name').'. Цены, характеристики, наличие. Доставка по городу, гарантия.');

        $categoryUrl = route('category.show', $category);
        $baseUrl = match (true) {
            $seoCollection !== null => route('category.collection', [$category, $seoCollection]),
            $manufacturer !== null => route('category.manufacturer', [$category, $manufacturer]),
            default => $categoryUrl,
        };
        $pageRoute = fn (int $page): string => $page > 1 ? $baseUrl.'?page='.$page : $baseUrl;

        $breadcrumbs->apply(array_values(array_filter([
            ['name' => config('shop.name'), 'url' => route('home')],
            $category->parent ? ['name' => $category->parent->name, 'url' => route('category.show', $category->parent)] : null,
            ['name' => $category->name, 'url' => $categoryUrl],
            $manufacturer ? ['name' => $manufacturer->name, 'url' => $baseUrl] : null,
            $seoCollection ? ['name' => $seoCollection->name, 'url' => $baseUrl] : null,
        ])));

        if ($manufacturer !== null && ! $brandPages->isIndexable($category, $manufacturer)) {
            SEOMeta::setRobots('noindex, follow');
        }

        if (($manufacturer === null && ! $filter->isActive() && $products->total() === 0) || ($seoCollection && (! $seoCollection->indexable || $page > 1))) {
            SEOMeta::setRobots('noindex, follow');
        }

        if ($seoCollection && $filter->isActive()) {
            SEOMeta::setRobots('noindex, follow');
            SEOMeta::setCanonical($baseUrl);

            return;
        }

        if ($this->isSelection($filter, $manufacturer)) {
            SEOMeta::setRobots('noindex, follow');
            SEOMeta::setCanonical($this->indexableUrl($category, $manufacturer, $filter, $brandPages));

            return;
        }

        SEOMeta::setCanonical($pageRoute($page));

        if ($page > 1) {
            SEOMeta::setPrev($pageRoute($page - 1));
        }

        if ($products->hasMorePages()) {
            SEOMeta::setNext($pageRoute($page + 1));
        }
    }

    /**
     * Отбор, который не должен попадать в индекс. Производитель на странице
     * производителя задан адресом и отбором не считается.
     */
    private function isSelection(CatalogFilter $filter, ?Manufacturer $manufacturer): bool
    {
        return $filter->attributeValueIds !== []
            || $filter->caseTypeIds !== []
            || ($manufacturer === null && $filter->manufacturerIds !== []);
    }

    private function indexableUrl(Category $category, ?Manufacturer $manufacturer, CatalogFilter $filter, BrandPages $brandPages): string
    {
        if ($manufacturer === null && count($filter->manufacturerIds) === 1) {
            $candidate = Manufacturer::query()->find($filter->manufacturerIds[0]);
            $manufacturer = $candidate !== null && $brandPages->isIndexable($category, $candidate) ? $candidate : null;
        }

        return $manufacturer === null || ! $brandPages->isIndexable($category, $manufacturer)
            ? route('category.show', $category)
            : route('category.manufacturer', [$category, $manufacturer]);
    }

    private function conditions(Category $category, ?SeoCollection $seoCollection): CatalogFilter
    {
        if ($seoCollection === null) {
            return new CatalogFilter;
        }

        abort_unless($category->status && $seoCollection->status, 404);

        return $seoCollection->conditions();
    }

    /**
     * Товары раздела вместе с подразделами.
     *
     * @return Builder<Product>
     */
    private function filteredProducts(Category $category, CatalogFilter $filter, CatalogFilter $conditions): Builder
    {
        return Product::query()
            ->visibleOnStorefront()
            ->inCategoryTree($category)
            ->catalogFilter($conditions)
            ->catalogFilter($filter);
    }
}
