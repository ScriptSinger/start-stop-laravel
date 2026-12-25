<?php

declare(strict_types=1);

namespace App\MoonShine\Fields;

use App\Models\Attribute;
use App\Models\AttributeValue;

class AttributeValueOptions
{
    /**
     * Значения, сгруппированные по характеристикам; в подписи — и
     * характеристика: «Емкость · 60 Ah».
     *
     * @return array<string, array<int, string>>
     */
    public static function make(): array
    {
        return Attribute::query()
            ->with(['values' => fn ($query) => $query->orderBy('sort_order')->orderBy('value')])
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Attribute $attribute): array => [
                // «Емкость · 60 Ah»: поиск находит и по характеристике, и по значению.
                $attribute->name => $attribute->values
                    ->mapWithKeys(fn (AttributeValue $value): array => [$value->id => $attribute->name.' · '.$value->value])
                    ->all(),
            ])
            ->all();
    }
}
