<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Supplier\Pages;

use App\Models\Supplier;
use App\MoonShine\Resources\Supplier\SupplierResource;
use App\MoonShine\Resources\SupplierOffer\SupplierOfferResource;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;

/**
 * @extends IndexPage<SupplierResource>
 */
class SupplierIndexPage extends IndexPage
{
    protected bool $isLazy = true;

    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),
            Text::make('Название', 'name')->sortable(),
            Text::make('Формат прайса', 'format', fn ($supplier): string => $supplier->format->label())->sortable(),
            Number::make('Наценка, %', 'markup_percent')->sortable(),
            Number::make('Срок, раб. дней', 'lead_working_days')->sortable(),
            Text::make('Порог остатка', 'min_quantity', fn ($supplier): string => $supplier->ignore_quantity ? 'не учитывается' : 'от '.$supplier->min_quantity.' шт.')->sortable(),
            Number::make('Позиций в прайсе', 'offers_count')->sortable(),
            Preview::make('Предложения', 'id', function (Supplier $supplier): string {
                $url = app(SupplierOfferResource::class)->getIndexPageUrl().'?'.http_build_query(['filter' => ['supplier_id' => $supplier->id]]);

                return '<a href="'.e($url).'">Посмотреть</a>';
            }),
            Switcher::make('Активен', 'is_active')->sortable(),
        ];
    }

    protected function modifyListComponent(ComponentContract $component): ComponentContract
    {
        return $component->customAttributes(['data-resizable' => '']);
    }
}
