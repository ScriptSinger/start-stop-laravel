<?php

namespace App\Services\CarLanding;

use App\Enums\CatalogSort;
use App\Models\BatteryFitment;
use App\Models\Product;
use App\Services\CarBrandVisibility;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Посадочные страницы «Аккумулятор для <модель>»: модели марки из данных
 * подбора и подходящие им товары.
 *
 * В данных одна модель записана по-разному («ВАЗ (Lada) Largus» и «Largus»)
 * — склеиваем по названию без марки. Страница есть только у модели, для
 * которой нашёлся хотя бы один товар: пустые автоматические страницы
 * поисковики считают мусором и понижают за них весь сайт.
 *
 * Расчёт тяжёлый (у Toyota около секунды), поэтому модели и наборы товаров
 * лежат в общем кеше. Каждую ночь refresh() считает всё заново под новой
 * версией ключей (car-landings:refresh в routes/console.php). Правка
 * подбора в админке сбрасывает кеш сразу (invalidate()), страницы
 * пересчитываются при открытии. Цены и наличие берутся из базы как есть.
 */
class CarLandingCatalog
{
    private const CACHE_HOURS = 26;

    private const VERSION_KEY = 'car-landings:version';

    /**
     * Ссылки со страницы товара на посадочные. Ключ без версии: правка подбора
     * в админке не должна на сутки убирать блок со всех товаров, а устаревшая
     * ссылка живёт не дольше ночного пересчёта.
     */
    private const PRODUCT_LINKS_KEY = 'car-landings:product-links:';

    private const PRODUCT_LINKS_HOURS = 48;

    private const PRODUCT_LINKS_MODELS_PER_BRAND = 2;

    private const PRODUCT_LINKS_MAX_MODELS = 12;

    /**
     * @var array<string, list<int>>
     */
    private array $productIdsCache = [];

    /** @var array<int, int>|null */
    private ?array $visibleProductIds = null;

    /**
     * @var array<string, Collection<int, CarModel>>
     */
    private array $modelsCache = [];

    /**
     * @var Collection<int, CarBrand>|null
     */
    private ?Collection $brandsCache = null;

    public function brand(string $slug): ?CarBrand
    {
        return $this->brands()->first(fn (CarBrand $brand): bool => $brand->slug === $slug);
    }

    /**
     * Марки из данных подбора, кроме групп спецтехники (shop.car_landings).
     * Есть ли у марки страницы — решают её модели: см. models().
     *
     * @return Collection<int, CarBrand>
     */
    public function brands(): Collection
    {
        return $this->brandsCache ??= BatteryFitment::query()
            ->whereNotIn('brand', app(CarBrandVisibility::class)->disabled())
            ->whereNotIn('brand', config('shop.car_landings.excluded_brands'))
            ->where('brand', '!=', '')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand')
            ->map(function (string $fitmentBrand): CarBrand {
                $name = config('shop.car_landings.brand_names')[$fitmentBrand] ?? $fitmentBrand;

                return new CarBrand(Str::slug($name), $name, $fitmentBrand, config('shop.car_landings.skip_models')[$fitmentBrand] ?? []);
            })
            ->filter(fn (CarBrand $brand): bool => $brand->slug !== '')
            ->values();
    }

    /**
     * Марки, у которых есть хотя бы одна страница модели.
     *
     * @return Collection<int, CarBrand>
     */
    public function brandsWithModels(): Collection
    {
        return $this->brands()->filter(fn (CarBrand $brand): bool => $this->models($brand)->isNotEmpty())->values();
    }

    /**
     * Модели марки, для которых есть товары, по названию.
     *
     * @return Collection<int, CarModel>
     */
    public function models(CarBrand $brand): Collection
    {
        return $this->modelsCache[$brand->slug] ??= $this->hydrateModels($brand, Cache::remember(
            $this->cacheKey("models:{$brand->slug}"),
            now()->addHours(self::CACHE_HOURS),
            fn (): array => $this->findModels($brand)
                ->map(fn (CarModel $model): array => [
                    'name' => $model->name,
                    'slug' => $model->slug,
                    'fitment_ids' => $model->fitments->modelKeys(),
                    'product_ids' => $this->findProductIds($model),
                ])
                ->all(),
        ));
    }

    /**
     * Кеш хранит только простые данные — объекты Laravel из кеша не
     * восстанавливает (cache.serializable_classes): собираем модели заново
     * по id записей подбора, одним запросом.
     *
     * @param  list<array{name: string, slug: string, fitment_ids: list<int>, product_ids: list<int>}>  $rows
     * @return Collection<int, CarModel>
     */
    private function hydrateModels(CarBrand $brand, array $rows): Collection
    {
        $fitments = BatteryFitment::query()
            ->whereKey(array_merge(...array_column($rows, 'fitment_ids')))
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        $models = collect();
        foreach ($rows as $row) {
            $ids = $this->visibleIds($row['product_ids']);
            if ($ids === []) {
                continue;
            }
            $model = new CarModel(
                $brand,
                $row['slug'],
                $row['name'],
                collect($row['fitment_ids'])->map(fn (int $id): ?BatteryFitment => $fitments->get($id))->filter()->values(),
            );
            $this->productIdsCache[$model->key()] = $ids;
            $models->push($model);
        }

        return $models;
    }

    /**
     * Сбросить кеш: следующая версия ключей, страницы посчитаются заново
     * при первом открытии.
     */
    public function invalidate(): void
    {
        Cache::forever(self::VERSION_KEY, $this->version() + 1);
        $this->releaseMemory();
        $this->brandsCache = null;
    }

    /**
     * Пересчитать всё для всех марок под новой версией ключей: старые
     * значения доживают своё и удаляются по сроку.
     *
     * @return int сколько страниц (моделей и поколений) посчитано
     */
    public function refresh(): int
    {
        $this->invalidate();

        $popularBrands = config('shop.car_landings.popular_brands', []);

        // товар → марка → самые «массовые» подходящие ему модели (до PRODUCT_LINKS_MODELS_PER_BRAND)
        $links = [];

        $pages = $this->brands()->sum(function (CarBrand $brand) use (&$links, $popularBrands): int {
            $models = $this->models($brand);

            if (in_array($brand->slug, $popularBrands, true)) {
                foreach ($models as $model) {
                    // Чем больше записей подбора (поколения, моторы), тем массовее модель.
                    $weight = $model->fitments->count();

                    foreach ($this->productIds($model) as $productId) {
                        $candidates = $links[$productId][$brand->slug] ?? [];
                        $candidates[] = ['slug' => $model->slug, 'name' => $model->fullName(), 'weight' => $weight];
                        usort($candidates, fn (array $a, array $b): int => $b['weight'] <=> $a['weight']);

                        $links[$productId][$brand->slug] = array_slice($candidates, 0, self::PRODUCT_LINKS_MODELS_PER_BRAND);
                    }
                }
            }

            $pages = $models->sum(fn (CarModel $model): int => 1 + $this->generations($model)->count());

            // Всё уже в кеше — в памяти процесса держать незачем.
            $this->releaseMemory();

            return $pages;
        });

        foreach ($links as $productId => $byBrand) {
            Cache::put(self::PRODUCT_LINKS_KEY.$productId, $this->productLinks($byBrand, $popularBrands), now()->addHours(self::PRODUCT_LINKS_HOURS));
        }

        return $pages;
    }

    /**
     * Ходовые модели, которым подходит товар, — для блока «Подходит для
     * автомобилей» на его странице. Берёт готовое из кеша (его наполняет
     * refresh()): считать это на лету слишком долго. Нет в кеше — блока нет.
     *
     * @return array{models: list<array{name: string, url: string}>}
     */
    public function linksForProduct(int $productId): array
    {
        $links = Cache::get(self::PRODUCT_LINKS_KEY.$productId);

        if (! is_array($links)) {
            return ['models' => []];
        }

        return [
            'models' => array_map(
                fn (array $model): array => ['name' => $model['name'], 'url' => route('car-landing.model', [$model['brand'], $model['slug']])],
                array_values(array_filter($links['models'] ?? [], fn (array $model): bool => $this->brand($model['brand']) !== null)),
            ),
        ];
    }

    /**
     * Модели ходовых марок (shop.car_landings.popular_brands) в порядке этого
     * списка. Редкие марки в блок не попадают: покупателю нужны Lada и Kia, а
     * не Aston Martin, а сотни одинаковых ссылок на странице — повод для
     * поисковика счесть блок переоптимизацией.
     *
     * @param  array<string, list<array{slug: string, name: string, weight: int}>>  $byBrand
     * @param  list<string>  $popularBrands
     * @return array{models: list<array{name: string, slug: string, brand: string}>}
     */
    private function productLinks(array $byBrand, array $popularBrands): array
    {
        $models = [];

        foreach ($popularBrands as $brandSlug) {
            foreach ($byBrand[$brandSlug] ?? [] as $model) {
                $models[] = ['name' => $model['name'], 'slug' => $model['slug'], 'brand' => $brandSlug];
            }
        }

        return ['models' => array_slice($models, 0, self::PRODUCT_LINKS_MAX_MODELS)];
    }

    /**
     * Забыть посчитанное в памяти процесса (в общем кеше оно остаётся).
     * Для обхода всех марок подряд: иначе 16 тысяч записей подбора
     * со всеми моделями не помещаются в лимит памяти PHP.
     */
    public function releaseMemory(): void
    {
        $this->modelsCache = [];
        $this->productIdsCache = [];
        $this->visibleProductIds = null;
    }

    /**
     * @return Collection<int, CarModel>
     */
    private function findModels(CarBrand $brand): Collection
    {
        return BatteryFitment::query()
            ->where('brand', $brand->fitmentBrand)
            ->orderBy('id')
            ->get()
            ->filter(fn (BatteryFitment $fitment): bool => $fitment->hasSelectionData())
            ->groupBy(fn (BatteryFitment $fitment): string => $this->modelName($brand, $fitment))
            ->reject(fn (Collection $fitments, string $name): bool => in_array($name, $brand->skipModels, true))
            ->map(fn (Collection $fitments, string $name): CarModel => new CarModel($brand, Str::slug($name), $name, $fitments->values()))
            ->filter(fn (CarModel $model): bool => $model->slug !== '')
            ->sortBy(fn (CarModel $model): string => $model->name, SORT_NATURAL)
            ->values();
    }

    /**
     * Включённая марка по тому, как она записана в данных подбора.
     */
    public function brandForFitment(string $fitmentBrand): ?CarBrand
    {
        return $this->brands()->first(fn (CarBrand $brand): bool => $brand->fitmentBrand === $fitmentBrand);
    }

    /**
     * Страница модели для записи подбора («ВАЗ (Lada)» + «Vesta»), если она есть.
     */
    public function modelFor(string $fitmentBrand, string $fitmentModel): ?CarModel
    {
        $brand = $this->brandForFitment($fitmentBrand);

        if ($brand === null) {
            return null;
        }

        $name = $this->modelName($brand, new BatteryFitment(['model' => $fitmentModel]));

        return $this->models($brand)->first(fn (CarModel $model): bool => $model->name === $name);
    }

    public function model(CarBrand $brand, string $slug): ?CarModel
    {
        return $this->models($brand)->first(fn (CarModel $model): bool => $model->slug === $slug);
    }

    /**
     * Поколения модели, для которых есть товары.
     *
     * @return Collection<int, CarGeneration>
     */
    public function generations(CarModel $model): Collection
    {
        return $model->generations()
            ->filter(fn (CarGeneration $generation): bool => $this->productIds($generation) !== [])
            ->values();
    }

    public function generation(CarModel $model, string $slug): ?CarGeneration
    {
        return $this->generations($model)->first(fn (CarGeneration $generation): bool => $generation->slug === $slug);
    }

    /**
     * Свой набор аккумуляторов, а не тот же, что у всей модели. Иначе
     * страница поколения — копия страницы модели: в поиск отдаём только её.
     */
    public function hasOwnProducts(CarGeneration $generation): bool
    {
        return $this->productIds($generation) !== $this->productIds($generation->model);
    }

    /**
     * Сравниваем всю подборку, а не только первую страницу. Если совпадает
     * и модель, и поколение, сразу указываем основной адрес модели.
     */
    public function matchingLandingUrl(CarModel $model, BatteryFitment $fitment): ?string
    {
        $ids = Product::query()->visibleOnStorefront()->fitsBattery($fitment)->orderBy('id')->pluck('id')->all();

        if ($ids === []) {
            return null;
        }

        if ($ids === $this->productIds($model)) {
            return $model->url();
        }

        $generation = $model->generations()->first(
            fn (CarGeneration $generation): bool => $generation->fitments->contains('id', $fitment->id),
        );

        return $generation && $ids === $this->productIds($generation) ? $generation->url() : null;
    }

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function products(CarModel|CarGeneration $subject, CatalogSort $sort, int $perPage): LengthAwarePaginator
    {
        return Product::query()
            ->visibleOnStorefront()
            ->whereKey($this->productIds($subject))
            ->withCardData()
            ->sortedBy($sort)
            ->paginate($perPage);
    }

    /**
     * Товары, подходящие хоть одной записи модели или поколения. Одинаковые
     * по параметрам записи проверяем один раз.
     *
     * @return list<int>
     */
    public function productIds(CarModel|CarGeneration $subject): array
    {
        if (isset($this->productIdsCache[$subject->key()])) {
            return $this->productIdsCache[$subject->key()];
        }

        $matchingIds = Cache::remember(
            $this->cacheKey('products:'.$subject->key()),
            now()->addHours(self::CACHE_HOURS),
            fn (): array => $this->findProductIds($subject),
        );

        return $this->productIdsCache[$subject->key()] = $this->visibleIds($matchingIds);
    }

    /**
     * @param  list<int>  $matchingIds
     * @return list<int>
     */
    private function visibleIds(array $matchingIds): array
    {
        $this->visibleProductIds ??= Product::query()->visibleOnStorefront()->pluck('id', 'id')->all();

        return array_values(array_filter($matchingIds, fn (int $id): bool => isset($this->visibleProductIds[$id])));
    }

    /**
     * @return list<int>
     */
    private function findProductIds(CarModel|CarGeneration $subject): array
    {
        return $subject->fitments
            ->unique(fn (BatteryFitment $fitment): string => $fitment->capacity.'|'.$fitment->polarity.'|'.$fitment->dims)
            ->flatMap(fn (BatteryFitment $fitment): Collection => Product::query()
                ->fitsBattery($fitment)
                ->pluck('id'))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * «ВАЗ (Lada) Largus» и «Largus» → «Largus».
     */
    private function modelName(CarBrand $brand, BatteryFitment $fitment): string
    {
        $model = trim((string) $fitment->model);

        if (str_starts_with(mb_strtolower($model), mb_strtolower($brand->fitmentBrand))) {
            $model = trim(mb_substr($model, mb_strlen($brand->fitmentBrand)));
        }

        return $model;
    }

    private function cacheKey(string $suffix): string
    {
        return 'car-landings:fitment:v'.$this->version().':'.$suffix;
    }

    private function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
