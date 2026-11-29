<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\SupplierOffer\Pages;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;
use App\MoonShine\Fields\Money;
use App\MoonShine\Resources\Product\ProductResource;
use App\MoonShine\Resources\SupplierOffer\SupplierOfferResource;
use Illuminate\Database\Eloquent\Builder;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Preview;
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
            Text::make('В последнем прайсе', 'in_price', fn (SupplierOffer $offer): string => $offer->in_price ? 'Да' : 'Нет')->sortable(),
            Preview::make('Товар сайта', 'product_id', function (SupplierOffer $offer): string {
                if ($offer->product === null) {
                    return $offer->product_id === null ? 'Не привязан' : 'Товар удалён (ID '.$offer->product_id.')';
                }

                $url = app(ProductResource::class)->getDetailPageUrl($offer->product_id);

                return '<a href="'.e($url).'">'.e($offer->product->name).'</a>';
            })->sortable(fn (Builder $query, string $column, string $direction): Builder => $query->orderBy(
                Product::query()->select('name')->whereColumn('products.id', 'supplier_offers.product_id'), $direction,
            )),
        ];
    }

    protected function modifyListComponent(ComponentContract $component): ComponentContract
    {
        return $component->customAttributes(['data-resizable' => '']);
    }

    protected function filters(): iterable
    {
        return [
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
        ];
    }
}
