<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\SupplierOffer\Pages;

use App\Enums\SupplierOfferPriceStatus;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;
use App\MoonShine\Fields\Money;
use App\MoonShine\Resources\Product\ProductResource;
use App\MoonShine\Resources\Supplier\SupplierResource;
use App\MoonShine\Resources\SupplierOffer\SupplierOfferResource;
use App\Services\Backup\DatabaseBackup;
use App\Services\Supplier\SupplierProductSearch;
use App\Services\Supplier\SupplierStockSync;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\ModalContract;
use MoonShine\Laravel\Http\Responses\MoonShineJsonResponse;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\Ability;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Badge;
use MoonShine\UI\Components\Collapse;
use MoonShine\UI\Components\FlexibleRender;
use MoonShine\UI\Components\FormBuilder;
use MoonShine\UI\Components\Heading;
use MoonShine\UI\Components\Layout\Div;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Hidden;
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Range;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

/** @extends IndexPage<SupplierOfferResource> */
class SupplierOfferIndexPage extends IndexPage
{
    protected bool $isLazy = true;

    protected function fields(): iterable
    {
        return [
            Text::make('Поставщик', 'supplier_id', fn (SupplierOffer $offer): string => $offer->supplier?->name ?? '—')
                ->sortable(fn (Builder $query, string $column, string $direction): Builder => $query->orderBy(
                    Supplier::query()->select('name')->whereColumn('suppliers.id', 'supplier_offers.supplier_id'), $direction,
                )),
            Text::make('Код или название для сопоставления', 'supplier_code')->sortable(),
            Text::make('Название в прайсе', 'name')->sortable(),
            Money::make('Закупка', 'cost')->sortable(),
            Text::make('Остаток', 'quantity', fn (SupplierOffer $offer): string => $offer->quantity === null ? 'Не указан' : (string) $offer->quantity)->sortable(),
            Preview::make('В последнем прайсе', 'in_price', function (SupplierOffer $offer): string {
                $status = SupplierOfferPriceStatus::fromPresence($offer->in_price);

                return (string) Badge::make($status->toString(), $status->getColor());
            })->sortable(),
            Preview::make('Товар сайта', 'product_id', function (SupplierOffer $offer): string {
                if ($offer->product === null) {
                    return $offer->product_id === null ? 'Не привязан' : 'Товар удалён (ID '.$offer->product_id.')';
                }

                $url = app(ProductResource::class)->getDetailPageUrl($offer->product_id);

                return '<a href="'.e($url).'">'.e($offer->product->name).'</a>';
            })->sortable(fn (Builder $query, string $column, string $direction): Builder => $query->orderBy(
                Product::query()->select('name')->whereColumn('products.id', 'supplier_offers.product_id'), $direction,
            )),
            Preview::make('Действие', 'id', fn (SupplierOffer $offer): string => $this->linkActions($offer)),
            Preview::make('', 'details', fn (SupplierOffer $offer): string => $this->detailsButton($offer)),
        ];
    }

    private function detailsButton(SupplierOffer $offer): string
    {
        $details = TableBuilder::make([
            Text::make('Поставщик', 'supplier'),
            Text::make('Название в прайсе', 'name'),
            Text::make('Код или название для сопоставления', 'code'),
            Text::make('Закупочная цена', 'cost'),
            Text::make('Остаток поставщика', 'quantity'),
            Text::make('В последнем прайсе', 'in_price'),
            Text::make('Товар сайта', 'product'),
        ])->items([[
            'supplier' => $offer->supplier?->name ?? '—',
            'name' => $offer->name,
            'code' => $offer->supplier_code,
            'cost' => number_format((float) $offer->cost, fmod((float) $offer->cost, 1.0) !== 0.0 ? 2 : 0, ',', ' ').' ₽',
            'quantity' => $offer->quantity === null ? 'Не указан' : $offer->quantity.' шт.',
            'in_price' => $offer->in_price ? 'Да' : 'Нет',
            'product' => $offer->product?->name ?? ($offer->product_id === null ? 'Не привязан' : 'Товар удалён (ID '.$offer->product_id.')'),
        ]])->vertical(title: 3, value: 9)->simple()->preview()->class('table-divider')->customAttributes(['data-wrap-text' => '']);

        return (string) ActionButton::make('')
            ->icon('eye')
            ->square()
            ->inModal(title: 'Предложение поставщика', name: 'supplier-offer-details-'.$offer->id, builder: fn (ModalContract $modal): ModalContract => $modal->wide(), components: [$details])
            ->customAttributes(['title' => 'Просмотреть предложение', 'aria-label' => 'Просмотреть предложение'])
            ->render();
    }

    private function linkActions(SupplierOffer $offer): string
    {
        if (! app(SupplierResource::class)->can(Ability::UPDATE) || ! $offer->in_price) {
            return '—';
        }

        $draft = session()->get('supplier_offer_links.'.$offer->id);
        if (is_array($draft)) {
            $product = isset($draft['product_id']) ? Product::query()->with('attributeValues.attribute')->find($draft['product_id']) : null;
            $offer->product?->loadMissing('attributeValues.attribute');
            $current = $offer->product ? $this->productDescription($offer->product) : ($offer->product_id === null ? 'Не привязан' : 'Товар удалён (ID '.$offer->product_id.')');
            $comparison = FlexibleRender::make(view('components.supplier-offer-comparison', [
                'offer' => $offer,
                'product' => $product,
                'current' => $current,
                'isUnlink' => $draft['product_id'] === null,
            ]));
            $apply = ActionButton::make('Подтвердить')->method('applyLink', params: ['offer_id' => $offer->id])
                ->removeAttribute('data-async-method')->async(HttpMethod::POST)->primary();
            $cancel = ActionButton::make('Отменить')->method('cancelLink', params: ['offer_id' => $offer->id])->removeAttribute('data-async-method')->async(HttpMethod::POST);
            $review = ActionButton::make('Сравнить и подтвердить')->inModal(
                title: 'Проверка привязки',
                name: 'supplier-offer-review-'.$offer->id,
                builder: fn (ModalContract $modal): ModalContract => $modal->wide()->open((int) request()->query('review_offer') === $offer->id),
                components: [$comparison, Div::make([$apply, $cancel])->class('flex gap-2')->customAttributes(['style' => 'margin-top: 1rem'])],
            );

            return (string) $review->render();
        }

        $select = ActionButton::make($offer->product_id === null ? 'Подобрать товар' : 'Изменить')
            ->inOffCanvas(title: 'Подобрать товар', name: 'supplier-offer-select-'.$offer->id, content: fn (): string => (string) FormBuilder::make()
                ->asyncMethod('stageLink', page: $this)
                ->fields([
                    Heading::make(e($offer->name).' · '.e($offer->supplier?->name ?? ''), h: 6),
                    Hidden::make('offer_id')->setValue($offer->id),
                    Select::make('Найти товар по названию, ID, коду или артикулу', 'product_id')
                        ->nullable()->required()->async($this->getCore()->getRouter()->getEndpoints()->method('searchProducts', page: $this))
                        ->settings(['wrapperClass' => 'ts-wrapper supplier-product-select', 'dropdownClass' => 'ts-dropdown supplier-product-options'])
                        ->hint('Сравните модель, ёмкость, полярность и габариты. Неактивный товар останется выключенным.'),
                ])->submit('Сравнить')->render());
        $result = (string) $select->render();
        if ($offer->product_id !== null) {
            $result .= ' '.(string) ActionButton::make('Отвязать')->method('stageUnlink', params: ['offer_id' => $offer->id])->removeAttribute('data-async-method')->async(HttpMethod::POST)->render();
        }

        return $result;
    }

    private function productDescription(Product $product): string
    {
        $attributes = $product->attributeValues->map(fn ($value): string => ($value->attribute?->name ?? 'Характеристика').': '.$value->value)->implode('; ');

        return $product->name.' · ID '.$product->id.' · '.($product->status ? 'Активен' : 'Неактивен').($attributes === '' ? '' : ' · '.$attributes);
    }

    #[AsyncMethod]
    public function searchProducts(Request $request): JsonResponse
    {
        return response()->json(['options' => app(SupplierProductSearch::class)->search($request)]);
    }

    #[AsyncMethod]
    public function stageLink(Request $request): MoonShineJsonResponse
    {
        $this->authorizeChange($request);
        $data = $request->validate(['offer_id' => ['required', 'integer'], 'product_id' => ['required', 'integer', 'exists:products,id']]);
        $product = Product::query()->findOrFail($data['product_id']);
        $offer = SupplierOffer::query()->where('in_price', true)->findOrFail($data['offer_id']);
        session()->put('supplier_offer_links.'.$offer->id, ['product_id' => $product->id, 'previous_id' => $offer->product_id, 'return_query' => $this->returnQuery($request)]);

        return $this->reviewResponse($offer->id);
    }

    #[AsyncMethod]
    public function stageUnlink(Request $request): MoonShineJsonResponse
    {
        $this->authorizeChange($request);
        $data = $request->validate(['offer_id' => ['required', 'integer']]);
        $offer = SupplierOffer::query()->where('in_price', true)->whereNotNull('product_id')->findOrFail($data['offer_id']);
        session()->put('supplier_offer_links.'.$offer->id, ['product_id' => null, 'previous_id' => $offer->product_id, 'return_query' => $this->returnQuery($request)]);

        return $this->reviewResponse($offer->id);
    }

    #[AsyncMethod]
    public function cancelLink(Request $request): MoonShineJsonResponse
    {
        $this->authorizeChange($request);
        $data = $request->validate(['offer_id' => ['required', 'integer']]);
        $draft = session()->pull('supplier_offer_links.'.$data['offer_id']);

        return $this->linkResponse('Выбор отменён.', $draft['return_query'] ?? []);
    }

    #[AsyncMethod]
    public function applyLink(Request $request, DatabaseBackup $backup, SupplierStockSync $sync): MoonShineJsonResponse
    {
        $this->authorizeChange($request);
        $data = $request->validate(['offer_id' => ['required', 'integer']]);
        $draft = session()->get('supplier_offer_links.'.$data['offer_id']);
        if (! is_array($draft) || ! array_key_exists('previous_id', $draft)) {
            throw ValidationException::withMessages(['offer_id' => 'Сначала выберите товар для проверки.']);
        }

        DB::transaction(function () use ($data, $draft, $backup, $sync): void {
            $supplierId = SupplierOffer::query()->whereKey($data['offer_id'])->value('supplier_id');
            Supplier::query()->whereKey($supplierId)->lockForUpdate()->firstOrFail();
            $offer = SupplierOffer::query()->lockForUpdate()->findOrFail($data['offer_id']);
            if (! $offer->in_price || $offer->product_id !== $draft['previous_id']) {
                throw ValidationException::withMessages(['offer_id' => 'Предложение изменилось. Выберите товар заново.']);
            }
            $productId = $draft['product_id'];
            if ($productId !== null && ! Product::query()->whereKey($productId)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['product_id' => 'Товар не найден или удалён.']);
            }
            $backup->create('before-supplier-links');
            $offer->update(['product_id' => $productId]);
            $sync->syncProducts(array_values(array_unique(array_filter([$draft['previous_id'], $productId], fn ($id): bool => $id !== null))));
        });
        session()->forget('supplier_offer_links.'.$data['offer_id']);

        return $this->linkResponse('Привязка сохранена. Доступность товаров пересчитана.', $draft['return_query'] ?? []);
    }

    private function authorizeChange(Request $request): void
    {
        abort_unless($request->isMethod('POST') && auth(config('moonshine.auth.guard', 'moonshine'))->check(), 403);
        abort_unless(app(SupplierResource::class)->can(Ability::UPDATE), 403);
    }

    private function returnQuery(Request $request): array
    {
        $query = [];
        parse_str((string) parse_url((string) $request->headers->get('referer'), PHP_URL_QUERY), $query);
        unset($query['review_offer']);

        return $query;
    }

    private function reviewResponse(int $offerId): MoonShineJsonResponse
    {
        $url = $this->getResource()->getIndexPageUrl().'?'.http_build_query(['filter' => ['offer_id' => $offerId], 'review_offer' => $offerId]);

        return MoonShineJsonResponse::make()->redirect($url);
    }

    private function linkResponse(string $message, array $query): MoonShineJsonResponse
    {
        $url = $this->getResource()->getIndexPageUrl();
        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return MoonShineJsonResponse::make()->toast($message, ToastType::SUCCESS)->redirect($url);
    }

    protected function modifyListComponent(ComponentContract $component): ComponentContract
    {
        return $component->customAttributes(['data-resizable' => '']);
    }

    protected function filters(): iterable
    {
        $activeFilters = request()->input('filter', []);
        $activeFilters = is_array($activeFilters) ? $activeFilters : [];

        return [
            Text::make('Название в прайсе', 'offer_name')
                ->hint('Можно указать часть названия')
                ->onApply(fn (Builder $query, mixed $value): Builder => $query->where('supplier_offers.name', 'like', '%'.addcslashes((string) $value, '%_\\').'%')),
            Select::make('Поставщик', 'supplier_id')->options(Supplier::query()->orderBy('name')->pluck('name', 'id')->all())->nullable(),
            Select::make('Привязка к товару', 'link_status')->options(['linked' => 'Привязаны', 'unlinked' => 'Не привязаны'])->nullable()
                ->onApply(fn (Builder $query, mixed $value): Builder => match ($value) {
                    'linked' => $query->whereNotNull('product_id'),
                    'unlinked' => $query->whereNull('product_id'),
                    default => $query,
                }),
            Select::make('В последнем прайсе', 'price_status')->options(['yes' => 'Да', 'no' => 'Нет'])->nullable()
                ->onApply(fn (Builder $query, mixed $value): Builder => match ($value) {
                    'yes' => $query->where('in_price', true),
                    'no' => $query->where('in_price', false),
                    default => $query,
                }),
            Select::make('Остаток', 'stock_status')->options(['available' => 'Больше нуля', 'empty' => 'Нет в наличии', 'unknown' => 'Не указан'])->nullable()
                ->onApply(fn (Builder $query, mixed $value): Builder => match ($value) {
                    'available' => $query->where('quantity', '>', 0),
                    'empty' => $query->where('quantity', 0),
                    'unknown' => $query->whereNull('quantity'),
                    default => $query,
                }),
            Range::make('Закупочная цена, ₽', 'cost')->nullable()
                ->fromAttributes(['placeholder' => 'От', 'aria-label' => 'Закупочная цена от'])
                ->toAttributes(['placeholder' => 'До', 'aria-label' => 'Закупочная цена до']),
            Collapse::make('Дополнительные фильтры предложения', [
                Text::make('Код поставщика', 'offer_code')
                    ->onApply(fn (Builder $query, mixed $value): Builder => $query->where('supplier_code', 'like', '%'.addcslashes((string) $value, '%_\\').'%')),
                Text::make('ID предложения', 'offer_id')->nullable()
                    ->onApply(fn (Builder $query, mixed $value): Builder => ctype_digit((string) $value) ? $query->whereKey((int) $value) : $query),
                Range::make('Остаток поставщика, шт.', 'quantity')->nullable()
                    ->fromAttributes(['placeholder' => 'От', 'aria-label' => 'Остаток поставщика от'])
                    ->toAttributes(['placeholder' => 'До', 'aria-label' => 'Остаток поставщика до']),
            ])->open(collect(['offer_code', 'offer_id', 'quantity'])->contains(fn (string $key): bool => filled($activeFilters[$key] ?? null)))->persist(false),

        ];
    }
}
