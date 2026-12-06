<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\PromoCode\Pages;

use App\Models\PromoCode;
use App\MoonShine\Resources\PromoCode\PromoCodeResource;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Ability;
use MoonShine\UI\Components\FlexibleRender;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;

/**
 * @extends IndexPage<PromoCodeResource>
 */
class PromoCodeIndexPage extends IndexPage
{
    protected bool $isLazy = true;

    protected function bottomLayer(): array
    {
        return [
            ...parent::bottomLayer(),
            FlexibleRender::make(view('components.promo-link-builder', [
                'promoCodes' => PromoCode::query()->orderBy('code')->get(['code', 'enabled', 'starts_at', 'ends_at']),
            ])),
        ];
    }

    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make(),
            Text::make('Промокод', 'code'),
            Text::make('Канал', 'channel'),
            Number::make('Скидка, ₽', 'discount'),
            Date::make('Начало', 'starts_at'),
            Date::make('Окончание', 'ends_at'),
            Preview::make('Состояние', 'status_label', fn (PromoCode $promo): string => $promo->statusLabel()),
            Switcher::make('Включён', 'enabled')
                ->updateOnPreview(condition: fn (): bool => $this->getResource()->can(Ability::UPDATE)),
        ];
    }
}
