<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\PromoCode;

use App\Models\PromoCode;
use App\MoonShine\Resources\PromoCode\Pages\PromoCodeFormPage;
use App\MoonShine\Resources\PromoCode\Pages\PromoCodeIndexPage;
use MoonShine\Contracts\Core\PageContract;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * @extends ModelResource<PromoCode, PromoCodeIndexPage, PromoCodeFormPage, null>
 */
class PromoCodeResource extends ModelResource
{
    protected string $model = PromoCode::class;

    protected string $title = 'Промокоды';

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::DELETE, Action::VIEW);
    }

    /**
     * @return list<class-string<PageContract>>
     */
    protected function pages(): array
    {
        return [
            PromoCodeIndexPage::class,
            PromoCodeFormPage::class,
        ];
    }
}
