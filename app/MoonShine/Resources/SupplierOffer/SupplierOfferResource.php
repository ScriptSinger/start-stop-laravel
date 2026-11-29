<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\SupplierOffer;

use App\Models\SupplierOffer;
use App\MoonShine\Resources\Concerns\ResetsPageOutOfRange;
use App\MoonShine\Resources\SupplierOffer\Pages\SupplierOfferIndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/** @extends ModelResource<SupplierOffer, SupplierOfferIndexPage, null, null> */
class SupplierOfferResource extends ModelResource
{
    use ResetsPageOutOfRange;

    protected string $model = SupplierOffer::class;

    protected string $title = 'Предложения поставщиков';

    protected array $with = ['supplier', 'product'];

    protected function search(): array
    {
        return ['name', 'supplier_code'];
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, []);
    }

    protected function pages(): array
    {
        return [SupplierOfferIndexPage::class];
    }
}
