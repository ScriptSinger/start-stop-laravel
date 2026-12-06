<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\PromoCode\Pages;

use App\Models\PromoCode;
use App\MoonShine\Resources\PromoCode\PromoCodeResource;
use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;

/**
 * @extends FormPage<PromoCodeResource>
 */
class PromoCodeFormPage extends FormPage
{
    /**
     * @return list<ComponentContract|FieldContract>
     */
    protected function fields(): iterable
    {
        $exists = $this->getResource()->getItem()?->exists === true;

        return [
            Box::make([
                ID::make(),
                Text::make('Промокод', 'code')->required()->readonly($exists)
                    ->hint('Заглавные русские или латинские буквы, цифры, дефис и подчёркивание. После создания код не меняется.'),
                Text::make('Канал', 'channel')->required()->readonly($exists)
                    ->hint('Например, Яндекс Директ. После создания канал не меняется.'),
                Number::make('Скидка, ₽', 'discount')->min(0)->required(),
                Date::make('Начало', 'starts_at')->nullable(),
                Date::make('Окончание', 'ends_at')->nullable()->hint('Акция действует до конца указанного дня по времени Уфы.'),
                Switcher::make('Включён', 'enabled')->default(true),
            ]),
        ];
    }

    protected function rules(DataWrapperContract $item): array
    {
        $promo = $item->getOriginal();
        $existing = $promo instanceof PromoCode && $promo->exists;

        return [
            'code' => ['required', 'string', 'max:100', 'regex:/^[А-ЯЁA-Z0-9_-]+$/u', Rule::unique('promo_codes', 'code')->ignore($item->getKey()), ...($existing ? [Rule::in([$promo->code])] : [])],
            'channel' => ['required', 'string', 'max:255', ...($existing ? [Rule::in([$promo->channel])] : [])],
            'discount' => ['required', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', ...request()->filled('starts_at') ? ['after_or_equal:starts_at'] : []],
        ];
    }
}
