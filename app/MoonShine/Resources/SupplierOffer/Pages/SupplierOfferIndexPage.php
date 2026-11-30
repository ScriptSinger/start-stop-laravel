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
use MoonShine\Support\Enums\Color;
use MoonShine\Support\Enums\ToastType;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Badge;
use MoonShine\UI\Components\Collapse;
use MoonShine\UI\Components\FlexibleRender;
use MoonShine\UI\Components\FormBuilder;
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
            Preview::make('Поставщик', 'supplier_id', function (SupplierOffer $offer): string {
                $name = e($offer->supplier?->name ?? '—');
                if ($offer->product?->supplier_id === $offer->supplier_id && $offer->product?->supplier_id !== null) {
                    $name .= ' '.Badge::make('Выбран для заказа', Color::GREEN);
                }

                return $name;
            })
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

        $button = $this->linkButton($offer, false);
        if ($offer->product_id !== null) {
            $button .= ' '.$this->linkButton($offer, true);
        }

        return $button;
    }

    private function linkButton(SupplierOffer $offer, bool $unlink): string
    {
        $title = $unlink ? 'Отвязать товар' : 'Подобрать товар';
        $select = $unlink ? null : Select::make('Найти товар по названию, ID, коду или артикулу', 'product_id')
            ->nullable()->required()->async($this->getCore()->getRouter()->getEndpoints()->method('searchProducts', page: $this))
            ->settings(['wrapperClass' => 'ts-wrapper supplier-product-select', 'dropdownClass' => 'ts-dropdown supplier-product-options']);

        $form = FormBuilder::make()->asyncMethod('applyLink', events: [$this->getListEventName()], page: $this)
            ->fields([
                Hidden::make('offer_id')->setValue($offer->id),
                Hidden::make('previous_id')->setValue($offer->product_id),
                Hidden::make('operation')->setValue($unlink ? 'unlink' : 'link'),
                FlexibleRender::make(view('components.supplier-offer-comparison', compact('offer', 'unlink', 'select'))),
            ])->submit($unlink ? 'Отвязать' : 'Привязать');

        return (string) ActionButton::make($unlink ? 'Отвязать' : ($offer->product_id === null ? $title : 'Изменить'))
            ->inModal(title: $title, name: ($unlink ? 'unlink-' : 'link-').$offer->id,
                builder: fn (ModalContract $modal): ModalContract => $modal->wide(), components: [$form])->render();
    }

    #[AsyncMethod]
    public function searchProducts(Request $request): JsonResponse
    {
        return response()->json(['options' => app(SupplierProductSearch::class)->search($request)]);
    }

    #[AsyncMethod]
    public function searchOffers(Request $request): JsonResponse
    {
        $data = $request->validate(['query' => ['nullable', 'string', 'max:150']]);
        $search = trim($data['query'] ?? '');
        $offers = SupplierOffer::query()->with('supplier:id,name')
            ->when($search !== '', fn (Builder $query): Builder => $query->where(function (Builder $query) use ($search): void {
                $query->where(function (Builder $names) use ($search): void {
                    foreach (preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                        $names->where('name', 'like', '%'.addcslashes($word, '%_\\').'%');
                    }
                })->orWhere('supplier_code', $search);
                if (ctype_digit($search)) {
                    $query->orWhere('id', (int) $search);
                }
            }))->orderBy('name')->orderBy('id')->limit(30)->get();

        return response()->json(['options' => $offers->map(fn (SupplierOffer $offer): array => [
            'value' => (string) $offer->id,
            'name' => $offer->name,
            'label' => $offer->name.' · '.$offer->supplier?->name.' · ID '.$offer->id,
        ])->all()]);
    }

    #[AsyncMethod]
    public function applyLink(Request $request, SupplierStockSync $sync): MoonShineJsonResponse
    {
        $this->authorizeChange($request);
        $data = $request->validate([
            'offer_id' => ['required', 'integer'],
            'operation' => ['required', 'in:link,unlink'],
            'previous_id' => ['present', 'nullable', 'integer'],
            'product_id' => ['required_if:operation,link', 'prohibited_if:operation,unlink', 'nullable', 'integer'],
        ]);
        $previousId = isset($data['previous_id']) ? (int) $data['previous_id'] : null;
        $productId = $data['operation'] === 'link' ? (int) $data['product_id'] : null;

        DB::transaction(function () use ($data, $previousId, $productId, $sync): void {
            $supplierId = SupplierOffer::query()->whereKey($data['offer_id'])->value('supplier_id');
            Supplier::query()->whereKey($supplierId)->lockForUpdate()->firstOrFail();
            $offer = SupplierOffer::query()->lockForUpdate()->findOrFail($data['offer_id']);
            if (! $offer->in_price || $offer->product_id !== $previousId) {
                throw ValidationException::withMessages(['offer_id' => 'Предложение изменилось. Выберите товар заново.']);
            }
            if ($productId !== null && ! Product::query()->whereKey($productId)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['product_id' => 'Товар не найден или удалён.']);
            }
            $offer->update(['product_id' => $productId]);
            $sync->syncProducts(array_values(array_unique(array_filter([$previousId, $productId], fn ($id): bool => $id !== null))));
        });

        return MoonShineJsonResponse::make()->toast('Привязка сохранена. Доступность товаров пересчитана.', ToastType::SUCCESS);
    }

    private function authorizeChange(Request $request): void
    {
        abort_unless($request->isMethod('POST') && auth(config('moonshine.auth.guard', 'moonshine'))->check(), 403);
        abort_unless(app(SupplierResource::class)->can(Ability::UPDATE), 403);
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
                ->hint('Название, код поставщика или ID предложения')
                ->customAttributes([
                    'data-product-search-url' => $this->getCore()->getRouter()->getEndpoints()->method('searchOffers', page: $this),
                    'autocomplete' => 'off',
                ])
                ->onApply(function (Builder $query, mixed $value): Builder {
                    if (preg_match('/ · ID ([0-9]+)$/u', (string) $value, $match)) {
                        return $query->where('supplier_offers.id', (int) $match[1]);
                    }

                    $search = trim((string) $value);

                    return $query->where(function (Builder $matches) use ($search): void {
                        $matches->where(function (Builder $names) use ($search): void {
                            foreach (preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                                $names->where('supplier_offers.name', 'like', '%'.addcslashes($word, '%_\\').'%');
                            }
                        })->orWhere('supplier_offers.supplier_code', $search);
                        if (ctype_digit($search)) {
                            $matches->orWhere('supplier_offers.id', (int) $search);
                        }
                    });
                }),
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
                Text::make('ID товара сайта', 'site_product_id')->nullable()
                    ->onApply(fn (Builder $query, mixed $value): Builder => ctype_digit((string) $value) ? $query->where('supplier_offers.product_id', (int) $value) : $query),
                Text::make('Код поставщика', 'offer_code')
                    ->onApply(fn (Builder $query, mixed $value): Builder => $query->where('supplier_code', 'like', '%'.addcslashes((string) $value, '%_\\').'%')),
                Text::make('ID предложения', 'offer_id')->nullable()
                    ->onApply(fn (Builder $query, mixed $value): Builder => ctype_digit((string) $value) ? $query->whereKey((int) $value) : $query),
                Range::make('Остаток поставщика, шт.', 'quantity')->nullable()
                    ->fromAttributes(['placeholder' => 'От', 'aria-label' => 'Остаток поставщика от'])
                    ->toAttributes(['placeholder' => 'До', 'aria-label' => 'Остаток поставщика до']),
            ])->open(collect(['site_product_id', 'offer_code', 'offer_id', 'quantity'])->contains(fn (string $key): bool => filled($activeFilters[$key] ?? null)))->persist(false),

        ];
    }
}
